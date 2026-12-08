<?php
declare(strict_types=1);

namespace Park;

use PDOException;

/** The rules for holding, paying for, cancelling and using tickets. */
final class Bookings
{
    public const MAX_SEATS = 8;
    public const HOLD_MINUTES = 10;
    public const TYPES = ['adult' => 'Adult', 'child' => 'Child (3–17)', 'senior' => 'Senior (65+)'];

    public const CARD_OK = '4242424242424242';
    public const CARD_DECLINED = '4000000000000002';

    public function __construct(private readonly Db $db)
    {
    }

    /** Seats nobody else can have right now. */
    public function takenSeats(int $performanceId): array
    {
        return array_column($this->db->all(
            "SELECT t.seat FROM tickets t JOIN bookings b ON b.id = t.booking_id
             WHERE t.performance_id = ? AND t.live = 1 AND (b.status = 'confirmed' OR b.held_until >= ?)",
            [$performanceId, now()],
        ), 'seat');
    }

    /**
     * Holds seats for ten minutes while the visitor pays.
     *
     * @param array<string, string> $choice seat => ticket type
     * @return string the booking reference
     */
    public function hold(int $siteId, int $userId, int $performanceId, array $choice): string
    {
        $show = $this->db->one(
            'SELECT p.*, e.id AS event_id, e.layout, e.needs_adult, e.is_active FROM performances p
             JOIN events e ON e.id = p.event_id WHERE p.id = ? AND e.site_id = ?',
            [$performanceId, $siteId],
        );
        if (!$show || !$show['is_active'] || $show['cancelled_at']) {
            throw new Problem('This date is no longer on sale.');
        }
        if ($show['starts_at'] <= now()) {
            throw new Problem('This event has already started.');
        }
        if ($choice === []) {
            throw new Problem('Choose at least one seat.');
        }
        if (count($choice) > self::MAX_SEATS) {
            throw new Problem('You can book up to ' . self::MAX_SEATS . ' seats at a time.');
        }
        $map = SeatMap::get($show['layout'])['seats'];
        foreach ($choice as $seat => $type) {
            if (!isset($map[$seat])) {
                throw new Problem('One of those seats does not exist. Please choose again.');
            }
            if (!isset(self::TYPES[$type])) {
                throw new Problem('Choose adult, child or senior for every seat.');
            }
        }
        if ($show['needs_adult'] && !in_array('adult', $choice, true)) {
            throw new Problem('Children must come with a grown-up, so this event needs at least one adult ticket.');
        }

        $prices = $this->prices((int) $show['event_id']);
        try {
            return $this->db->transaction(function () use ($siteId, $userId, $performanceId, $choice, $map, $prices): string {
                $this->releaseHolds($performanceId, $userId);
                $reference = 'LCP-' . self::code(6);
                $total = 0;
                $tickets = [];
                foreach ($choice as $seat => $type) {
                    $zone = $map[$seat]['zone'];
                    $pence = $prices[$zone][$type] ?? throw new Problem('That ticket is not on sale.');
                    $total += $pence;
                    $tickets[] = ['performance_id' => $performanceId, 'seat' => $seat, 'zone' => $zone,
                        'ticket_type' => $type, 'pence' => $pence, 'code' => self::code(16)];
                }
                $bookingId = $this->db->insert('bookings', [
                    'site_id' => $siteId, 'user_id' => $userId, 'performance_id' => $performanceId,
                    'reference' => $reference, 'status' => 'held', 'total_pence' => $total, 'created_at' => now(),
                    'held_until' => date('Y-m-d H:i:s', time() + self::HOLD_MINUTES * 60),
                ]);
                // If anybody else has one of these seats, the unique key refuses the insert.
                $this->db->insertMany('tickets', array_map(fn ($t) => ['booking_id' => $bookingId] + $t, $tickets));
                return $reference;
            });
        } catch (PDOException $problem) {
            if (Db::isDuplicate($problem) || in_array($problem->errorInfo[1] ?? 0, [1213, 1205], true)) {
                throw new Problem('Somebody just took one of those seats. Please pick another.');
            }
            throw $problem;
        }
    }

    /** Gives back seats whose ten minutes ran out, and this visitor's earlier unpaid choice. */
    private function releaseHolds(int $performanceId, int $userId): void
    {
        $this->db->run(
            "UPDATE bookings SET status = 'expired' WHERE performance_id = ? AND status = 'held' AND (held_until < ? OR user_id = ?)",
            [$performanceId, now(), $userId],
        );
        $this->db->run(
            "UPDATE tickets SET live = NULL WHERE performance_id = ? AND live = 1
             AND booking_id IN (SELECT id FROM bookings WHERE performance_id = ? AND status IN ('expired', 'cancelled'))",
            [$performanceId, $performanceId],
        );
    }

    /**
     * Takes a pretend payment. Only two test cards exist, and neither is stored.
     * Paying twice is harmless: the second attempt finds the booking already confirmed.
     */
    public function pay(int $bookingId, array $card, ?array $photo = null): void
    {
        $number = preg_replace('/\D/', '', (string) ($card['number'] ?? ''));
        $this->db->transaction(function () use ($bookingId, $card, $number, $photo): void {
            $booking = $this->db->one('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId]);
            if (!$booking) {
                throw new Problem('We cannot find that booking.');
            }
            if ($booking['status'] === 'confirmed') {
                return;
            }
            if ($booking['status'] !== 'held' || $booking['held_until'] < now()) {
                throw new Problem('Your ten minutes ran out and the seats went back on sale. Please choose again.');
            }
            $needsAdult = $this->db->value(
                'SELECT e.needs_adult FROM performances p JOIN events e ON e.id = p.event_id WHERE p.id = ?',
                [$booking['performance_id']],
            );
            if ($needsAdult && !$photo) {
                throw new Problem('Please add a photo of the adult who is coming.');
            }
            self::checkCard($number, (string) ($card['expiry'] ?? ''), (string) ($card['cvc'] ?? ''));

            $this->db->run("UPDATE bookings SET status = 'confirmed', paid_at = ?, held_until = NULL WHERE id = ?", [now(), $bookingId]);
            $this->db->insert('payments', [
                'booking_id' => $bookingId, 'kind' => 'charge', 'pence' => $booking['total_pence'],
                'receipt' => 'PAY-' . self::code(10), 'card_last4' => substr($number, -4), 'created_at' => now(),
            ]);
            if ($needsAdult) {
                $this->db->insert('photos', ['booking_id' => $bookingId] + $photo);
            }
        });
    }

    public static function checkCard(string $number, string $expiry, string $cvc): void
    {
        if ($number === self::CARD_DECLINED) {
            throw new Problem('The card was declined. Your seats are still held, so try the other test card.');
        }
        if ($number !== self::CARD_OK) {
            throw new Problem('Only the test cards work here. Never type a real card number into a demo.');
        }
        if (!preg_match('~^\s*(0[1-9]|1[0-2])\s*/\s*(\d{2})\s*$~', $expiry, $m) || "20$m[2]$m[1]" < date('Ym')) {
            throw new Problem('Enter an expiry date in the future, like 12/' . date('y', strtotime('+2 years')) . '.');
        }
        if (!preg_match('/^\d{3}$/', $cvc)) {
            throw new Problem('The security code is three digits.');
        }
    }

    /** Full refund a day or more before, half between 12 and 24 hours, nothing after that. */
    public static function refund(int $pence, string $startsAt, ?int $now = null): int
    {
        $hours = (strtotime($startsAt) - ($now ?? time())) / 3600;
        return match (true) {
            $hours >= 24 => $pence,
            $hours >= 12 => intdiv($pence, 2),
            default => 0,
        };
    }

    /** Returns how much goes back to the customer. Staff cancellations always refund in full. */
    public function cancel(int $bookingId, string $reason, bool $byStaff = false): int
    {
        return $this->db->transaction(function () use ($bookingId, $reason, $byStaff): int {
            $booking = $this->db->one('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId]);
            if (!$booking || !in_array($booking['status'], ['confirmed', 'held'], true)) {
                throw new Problem('This booking is already cancelled.');
            }
            $startsAt = $this->db->value('SELECT starts_at FROM performances WHERE id = ?', [$booking['performance_id']]);
            if (!$byStaff && $startsAt <= now()) {
                throw new Problem('This event has started, so the booking cannot be cancelled.');
            }
            if ($this->db->value('SELECT COUNT(*) FROM tickets WHERE booking_id = ? AND checked_in_at IS NOT NULL', [$bookingId])) {
                throw new Problem('Somebody has already come in on this booking, so it cannot be cancelled.');
            }
            $refund = 0;
            if ($booking['status'] === 'confirmed') {
                $refund = $byStaff ? (int) $booking['total_pence'] : self::refund((int) $booking['total_pence'], $startsAt);
            }
            $this->db->run(
                "UPDATE bookings SET status = 'cancelled', cancelled_at = ?, cancel_reason = ?, refund_pence = ?, held_until = NULL WHERE id = ?",
                [now(), mb_substr($reason, 0, 200), $refund, $bookingId],
            );
            $this->db->run('UPDATE tickets SET live = NULL WHERE booking_id = ?', [$bookingId]);
            $this->db->run('DELETE FROM photos WHERE booking_id = ?', [$bookingId]);
            if ($refund > 0) {
                $this->db->insert('payments', ['booking_id' => $bookingId, 'kind' => 'refund', 'pence' => -$refund,
                    'receipt' => 'REF-' . self::code(10), 'created_at' => now()]);
            }
            return $refund;
        });
    }

    /** Scans a ticket at the gate. @return array{ok: bool, title: string, detail: string} */
    public function checkIn(int $siteId, string $code): array
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $ticket = $this->db->one(
            'SELECT t.*, b.status, b.reference, p.starts_at, e.title, u.name FROM tickets t
             JOIN bookings b ON b.id = t.booking_id JOIN performances p ON p.id = b.performance_id
             JOIN events e ON e.id = p.event_id JOIN users u ON u.id = b.user_id
             WHERE t.code = ? AND b.site_id = ?',
            [$code, $siteId],
        );
        if (!$ticket) {
            return ['ok' => false, 'title' => 'Not one of our tickets', 'detail' => 'Check the code and try again.'];
        }
        $who = "{$ticket['title']}, seat {$ticket['seat']} (" . self::TYPES[$ticket['ticket_type']] . "), booked by {$ticket['name']}";
        if ($ticket['status'] !== 'confirmed') {
            return ['ok' => false, 'title' => 'Not valid: booking ' . $ticket['status'], 'detail' => $who];
        }
        if (substr($ticket['starts_at'], 0, 10) !== date('Y-m-d')) {
            return ['ok' => false, 'title' => 'Wrong day: this is for ' . day($ticket['starts_at']), 'detail' => $who];
        }
        // Only one scan can win, even if two gates read the same ticket together.
        $won = $this->db->run('UPDATE tickets SET checked_in_at = ? WHERE id = ? AND checked_in_at IS NULL', [now(), $ticket['id']]);
        if (!$won) {
            $at = $this->db->value('SELECT checked_in_at FROM tickets WHERE id = ?', [$ticket['id']]);
            return ['ok' => false, 'title' => 'Already used at ' . clock($at), 'detail' => $who];
        }
        return ['ok' => true, 'title' => 'Welcome in', 'detail' => $who];
    }

    /** @return array<string, array<string, int>> zone => type => pence */
    public function prices(int $eventId): array
    {
        $prices = [];
        foreach ($this->db->all('SELECT * FROM prices WHERE event_id = ?', [$eventId]) as $row) {
            $prices[$row['zone']][$row['ticket_type']] = (int) $row['pence'];
        }
        return $prices;
    }

    /** A random code without letters that look like numbers. */
    public static function code(int $length): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $letters[random_int(0, 31)];
        }
        return $code;
    }
}
