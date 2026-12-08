<?php
declare(strict_types=1);

namespace Park;

/** Everything a member of the public can do. */
final class Visitor
{
    private Db $db;
    private Bookings $bookings;

    public function __construct(private readonly Web $web)
    {
        $this->db = $web->db;
        $this->bookings = new Bookings($web->db);
    }

    public function home(): void
    {
        $events = $this->db->all(
            'SELECT e.*, MIN(p.starts_at) AS next_at, MAX(p.starts_at) AS last_at, COUNT(p.id) AS dates,
                    (SELECT MIN(pence) FROM prices WHERE event_id = e.id) AS from_pence
             FROM events e JOIN performances p ON p.event_id = e.id
             WHERE e.site_id = ? AND e.is_active = 1 AND p.starts_at > ? AND p.cancelled_at IS NULL
             GROUP BY e.id ORDER BY next_at, e.id',
            [$this->web->site(), now()],
        );
        $this->web->page('home', ['title' => '', 'events' => $events, 'soon' => $this->shows(limit: 7)]);
    }

    /** Dates on sale, with how many seats are left. */
    private function shows(?int $eventId = null, int $limit = 80): array
    {
        $shows = $this->db->all(
            "SELECT p.id, p.starts_at, e.slug, e.title, e.venue, e.layout,
                    (SELECT COUNT(*) FROM tickets t JOIN bookings b ON b.id = t.booking_id WHERE t.performance_id = p.id
                     AND t.live = 1 AND (b.status = 'confirmed' OR b.held_until >= ?)) AS sold
             FROM performances p JOIN events e ON e.id = p.event_id
             WHERE e.site_id = ? AND e.is_active = 1 AND p.starts_at > ? AND p.cancelled_at IS NULL"
            . ($eventId ? ' AND e.id = ?' : '') . ' ORDER BY p.starts_at, p.id LIMIT ' . $limit,
            [now(), $this->web->site(), now(), ...($eventId ? [$eventId] : [])],
        );
        foreach ($shows as &$show) {
            $show['left'] = SeatMap::capacity($show['layout']) - (int) $show['sold'];
        }
        return $shows;
    }

    public function event(string $slug): void
    {
        $event = $this->db->one('SELECT * FROM events WHERE site_id = ? AND slug = ? AND is_active = 1', [$this->web->site(), $slug]);
        if (!$event) {
            $this->web->notFound();
        }
        $this->web->page('event', ['title' => $event['title'], 'about' => $event['summary'], 'event' => $event,
            'shows' => $this->shows((int) $event['id']), 'prices' => $this->bookings->prices((int) $event['id'])]);
    }

    private function show(string $id): array
    {
        $show = $this->db->one(
            'SELECT p.id, p.starts_at, p.cancelled_at, e.id AS event_id, e.slug, e.title, e.venue, e.layout, e.needs_adult, e.is_active, e.poster
             FROM performances p JOIN events e ON e.id = p.event_id WHERE p.id = ? AND e.site_id = ?',
            [(int) $id, $this->web->site()],
        );
        if (!$show) {
            $this->web->notFound();
        }
        if ($show['cancelled_at'] || !$show['is_active'] || $show['starts_at'] <= now()) {
            $this->web->say('That date is no longer on sale.', 'bad');
            $this->web->go('/');
        }
        return $show;
    }

    public function seats(string $id): void
    {
        $show = $this->show($id);
        $mine = $this->web->user() ? $this->db->all(
            "SELECT t.seat, t.ticket_type FROM tickets t JOIN bookings b ON b.id = t.booking_id
             WHERE t.performance_id = ? AND t.live = 1 AND b.user_id = ? AND b.status = 'held' AND b.held_until >= ?",
            [$show['id'], $this->web->user()['id'], now()],
        ) : [];
        $mine = array_column($mine, 'ticket_type', 'seat');
        $this->seatPage($show, $mine);
    }

    private function seatPage(array $show, array $mine): never
    {
        $this->web->page('seats', [
            'title' => 'Choose seats for ' . $show['title'], 'show' => $show, 'mine' => $mine,
            'map' => SeatMap::get($show['layout']),
            'taken' => array_diff_key(array_flip($this->bookings->takenSeats((int) $show['id'])), $mine),
            'prices' => $this->bookings->prices((int) $show['event_id']),
        ]);
    }

    public function hold(string $id): void
    {
        $show = $this->show($id);
        if (!$this->web->user()) {
            $_SESSION['next'] = "/book/{$show['id']}";
        }
        $user = $this->web->needUser();
        $choice = [];
        foreach ((array) ($_POST['seats'] ?? []) as $seat) {
            if (is_string($seat)) {
                $type = $_POST['type'][$seat] ?? 'adult';
                $choice[$seat] = is_string($type) ? $type : 'adult';
            }
        }
        try {
            $reference = $this->bookings->hold($this->web->site(), (int) $user['id'], (int) $show['id'], $choice);
        } catch (Problem $problem) {
            $this->web->say($problem->getMessage(), 'bad');
            $this->web->go("/book/{$show['id']}");
        }
        $this->web->go("/checkout/$reference");
    }

    /** A booking of the signed-in person's own. Anyone else's does not exist. */
    private function mine(string $reference): array
    {
        $user = $this->web->needUser();
        $booking = $this->db->one(
            'SELECT b.*, p.starts_at, e.title, e.slug, e.venue, e.minutes, e.needs_adult, e.poster, u.name
             FROM bookings b JOIN performances p ON p.id = b.performance_id JOIN events e ON e.id = p.event_id
             JOIN users u ON u.id = b.user_id WHERE b.reference = ? AND b.user_id = ?',
            [$reference, $user['id']],
        );
        if (!$booking) {
            $this->web->notFound();
        }
        $booking['tickets'] = $this->db->all('SELECT * FROM tickets WHERE booking_id = ? ORDER BY id', [$booking['id']]);
        return $booking;
    }

    public function checkout(string $reference): void
    {
        $booking = $this->mine($reference);
        if ($booking['status'] === 'confirmed') {
            $this->web->go("/bookings/$reference");
        }
        if ($booking['status'] !== 'held' || $booking['held_until'] < now()) {
            $this->web->say('Your ten minutes ran out and the seats went back on sale. Please choose again.', 'bad');
            $this->web->go("/book/{$booking['performance_id']}");
        }
        $this->web->page('checkout', ['title' => 'Pay for your tickets', 'booking' => $booking]);
    }

    public function pay(string $reference): void
    {
        $booking = $this->mine($reference);
        try {
            $photo = $booking['needs_adult'] ? Photo::fromRequest($this->web->isDemo()) : null;
            $this->bookings->pay((int) $booking['id'], [
                'number' => $this->web->post('number'), 'expiry' => $this->web->post('expiry'), 'cvc' => $this->web->post('cvc'),
            ], $photo);
        } catch (Problem $problem) {
            $this->web->say($problem->getMessage(), 'bad');
            $this->web->go("/checkout/$reference");
        }
        $_SESSION['fresh'] = $reference;
        $this->web->go("/bookings/$reference");
    }

    public function bookings(): void
    {
        $user = $this->web->needUser();
        $bookings = $this->db->all(
            "SELECT b.*, p.starts_at, e.title, e.venue, e.poster, (SELECT COUNT(*) FROM tickets WHERE booking_id = b.id) AS seats
             FROM bookings b JOIN performances p ON p.id = b.performance_id JOIN events e ON e.id = p.event_id
             WHERE b.user_id = ? AND (b.status IN ('confirmed', 'cancelled') OR (b.status = 'held' AND b.held_until >= ?))
             ORDER BY p.starts_at",
            [$user['id'], now()],
        );
        $this->web->page('bookings', ['title' => 'Your bookings', 'bookings' => $bookings]);
    }

    public function booking(string $reference): void
    {
        $booking = $this->mine($reference);
        if ($booking['status'] === 'held') {
            $this->web->go("/checkout/$reference");
        }
        if ($booking['status'] === 'expired') {
            $this->web->go('/bookings');
        }
        $fresh = ($_SESSION['fresh'] ?? '') === $reference;
        unset($_SESSION['fresh']);
        $this->web->page('booking', ['title' => $booking['title'], 'booking' => $booking, 'fresh' => $fresh,
            'refund' => Bookings::refund((int) $booking['total_pence'], $booking['starts_at']),
            'hasPhoto' => (bool) $this->db->value('SELECT 1 FROM photos WHERE booking_id = ?', [$booking['id']])]);
    }

    public function cancel(string $reference): void
    {
        $booking = $this->mine($reference);
        try {
            $refund = $this->bookings->cancel((int) $booking['id'], $this->web->post('reason') ?: 'No reason given');
            $this->web->say($refund ? 'Cancelled. ' . gbp($refund) . ' is on its way back to your card.' : 'Cancelled.');
        } catch (Problem $problem) {
            $this->web->say($problem->getMessage(), 'bad');
        }
        $this->web->go("/bookings/$reference");
    }

    public function calendar(string $reference): void
    {
        $b = $this->mine($reference);
        $utc = fn (int $t) => gmdate('Ymd\THis\Z', $t);
        $start = strtotime($b['starts_at']);
        $safe = fn (string $s) => addcslashes(strtr($s, ["\r" => '', "\n" => ' ']), ',;\\');
        header('Content-Type: text/calendar; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$b['reference']}.ics\"");
        echo implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//London Community Park//Bookings//EN', 'BEGIN:VEVENT',
            "UID:{$b['reference']}@london-park", 'DTSTAMP:' . $utc(time()), 'DTSTART:' . $utc($start), 'DTEND:' . $utc($start + $b['minutes'] * 60),
            'SUMMARY:' . $safe($b['title']), 'LOCATION:' . $safe($b['venue'] . ', London Community Park'),
            "DESCRIPTION:Booking {$b['reference']}", 'END:VEVENT', 'END:VCALENDAR', '']);
        exit;
    }

    /** Only the person who uploaded it, or staff of the same site, may look. */
    public function photo(string $reference): void
    {
        $user = $this->web->needUser();
        $photo = $this->db->one(
            'SELECT f.* FROM photos f JOIN bookings b ON b.id = f.booking_id WHERE b.reference = ? AND b.site_id = ? AND (b.user_id = ? OR ? = 1)',
            [$reference, $this->web->site(), $user['id'], (int) $this->web->isStaff()],
        );
        if (!$photo) {
            $this->web->notFound();
        }
        Photo::send($photo);
    }
}
