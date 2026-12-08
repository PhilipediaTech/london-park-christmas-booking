<?php
declare(strict_types=1);

namespace Park;

/** The office and the gate. Every action here needs a member of staff. */
final class Staff
{
    private const PER_PAGE = 20;
    private Db $db;
    private Bookings $bookings;
    private int $site;

    public function __construct(private readonly Web $web)
    {
        $web->needStaff();
        $this->db = $web->db;
        $this->bookings = new Bookings($web->db);
        $this->site = $web->site();
        // Photos are only needed until the day itself.
        $this->db->run(
            'DELETE FROM photos WHERE booking_id IN (SELECT b.id FROM bookings b JOIN performances p ON p.id = b.performance_id
             WHERE b.site_id = ? AND p.starts_at < ?)',
            [$this->site, date('Y-m-d 00:00:00')],
        );
    }

    public function dashboard(): void
    {
        $from = date('Y-m-d 00:00:00', strtotime('-13 days'));
        $before = date('Y-m-d 00:00:00', strtotime('-27 days'));
        $sales = [];
        for ($i = 13; $i >= 0; $i--) {
            $sales[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        foreach ($this->db->all(
            'SELECT DATE(y.created_at) AS d, SUM(y.pence) AS pence FROM payments y JOIN bookings b ON b.id = y.booking_id
             WHERE b.site_id = ? AND y.created_at >= ? GROUP BY DATE(y.created_at)',
            [$this->site, $from],
        ) as $row) {
            $sales[$row['d']] = (int) $row['pence'];
        }
        $earlier = (int) $this->db->value(
            'SELECT SUM(y.pence) FROM payments y JOIN bookings b ON b.id = y.booking_id WHERE b.site_id = ? AND y.created_at >= ? AND y.created_at < ?',
            [$this->site, $before, $from],
        );
        $shows = $this->db->all(
            "SELECT p.id, p.starts_at, e.id AS event_id, e.title, e.layout,
                    SUM(CASE WHEN t.live = 1 AND b.status = 'confirmed' THEN 1 ELSE 0 END) AS sold
             FROM performances p JOIN events e ON e.id = p.event_id
             LEFT JOIN tickets t ON t.performance_id = p.id LEFT JOIN bookings b ON b.id = t.booking_id
             WHERE e.site_id = ? AND p.starts_at > ? AND p.cancelled_at IS NULL
             GROUP BY p.id, p.starts_at, e.id, e.title, e.layout ORDER BY p.starts_at LIMIT 8",
            [$this->site, now()],
        );
        $this->web->page('staff/dashboard', [
            'title' => 'Office', 'wide' => true, 'sales' => $sales, 'earlier' => $earlier, 'shows' => $shows, 'gate' => $this->today(),
            'ahead' => $this->db->one(
                "SELECT COUNT(t.id) AS tickets, COUNT(DISTINCT b.id) AS bookings FROM bookings b JOIN tickets t ON t.booking_id = b.id
                 JOIN performances p ON p.id = b.performance_id WHERE b.site_id = ? AND b.status = 'confirmed' AND p.starts_at > ?",
                [$this->site, now()],
            ),
            'activity' => $this->db->all('SELECT * FROM activity WHERE site_id = ? ORDER BY created_at DESC, id DESC LIMIT 8', [$this->site]),
        ]);
    }

    private function today(): array
    {
        return $this->db->one(
            "SELECT COUNT(t.id) AS expected, COUNT(t.checked_in_at) AS arrived FROM tickets t JOIN bookings b ON b.id = t.booking_id
             JOIN performances p ON p.id = b.performance_id
             WHERE b.site_id = ? AND b.status = 'confirmed' AND p.starts_at >= ? AND p.starts_at < ?",
            [$this->site, date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))],
        );
    }

    public function events(): void
    {
        $this->web->page('staff/events', ['title' => 'Events', 'wide' => true, 'events' => $this->db->all(
            'SELECT e.*, (SELECT COUNT(*) FROM performances p WHERE p.event_id = e.id AND p.starts_at > ? AND p.cancelled_at IS NULL) AS dates,
                    (SELECT COUNT(*) FROM tickets t JOIN performances p ON p.id = t.performance_id JOIN bookings b ON b.id = t.booking_id
                     WHERE p.event_id = e.id AND t.live = 1 AND b.status = ?) AS sold
             FROM events e WHERE e.site_id = ? ORDER BY e.title',
            [now(), 'confirmed', $this->site],
        )]);
    }

    private function findEvent(string $id): array
    {
        return $this->db->one('SELECT * FROM events WHERE id = ? AND site_id = ?', [(int) $id, $this->site]) ?? $this->web->notFound();
    }

    public function event(string $id): void
    {
        $event = $id === 'new'
            ? ['id' => 0, 'title' => '', 'summary' => '', 'description' => '', 'venue' => '', 'layout' => 'theatre', 'poster' => 'carols', 'minutes' => 90, 'needs_adult' => 0, 'is_active' => 1]
            : $this->findEvent($id);
        $this->eventPage($event, $id === 'new' ? [] : $this->bookings->prices((int) $event['id']), []);
    }

    private function eventPage(array $event, array $prices, array $errors): never
    {
        $this->web->page('staff/event', [
            'title' => $event['id'] ? $event['title'] : 'New event', 'wide' => true, 'event' => $event, 'prices' => $prices, 'errors' => $errors,
            'locked' => $event['id'] && $this->hasTickets((int) $event['id']),
            'shows' => $event['id'] ? $this->db->all(
                "SELECT p.*, (SELECT COUNT(*) FROM tickets t JOIN bookings b ON b.id = t.booking_id WHERE t.performance_id = p.id AND t.live = 1 AND b.status = 'confirmed') AS sold
                 FROM performances p WHERE p.event_id = ? AND p.starts_at > ? ORDER BY p.starts_at",
                [$event['id'], now()],
            ) : [],
        ]);
    }

    private function hasTickets(int $eventId): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM tickets t JOIN performances p ON p.id = t.performance_id WHERE p.event_id = ? LIMIT 1', [$eventId]);
    }

    public function saveEvent(string $id): void
    {
        $old = $id === 'new' ? null : $this->findEvent($id);
        $event = [
            'title' => $this->web->post('title', 120), 'summary' => $this->web->post('summary', 220), 'description' => $this->web->post('description', 3000),
            'venue' => $this->web->post('venue', 120), 'layout' => $this->web->post('layout'), 'poster' => $this->web->post('poster'),
            'minutes' => (int) $this->web->post('minutes'), 'needs_adult' => (int) !empty($_POST['needs_adult']), 'is_active' => (int) !empty($_POST['is_active']),
        ];
        $errors = [];
        foreach (['title' => 'a title', 'summary' => 'a short line', 'description' => 'a description', 'venue' => 'where it happens'] as $field => $what) {
            if ($event[$field] === '') {
                $errors[$field] = "Enter $what.";
            }
        }
        if ($event['minutes'] < 10 || $event['minutes'] > 600) {
            $errors['minutes'] = 'Enter between 10 and 600 minutes.';
        }
        if (!isset(SeatMap::LAYOUTS[$event['layout']])) {
            $event['layout'] = 'theatre';
        }
        if ($old && $this->hasTickets((int) $old['id'])) {
            $event['layout'] = $old['layout'];   // people already have seats on this plan
        }
        if (!in_array($event['poster'], array_column(Season::programme(), 'poster'), true)) {
            $event['poster'] = 'carols';
        }
        $prices = [];
        foreach (array_keys(SeatMap::ZONES) as $zone) {
            foreach (array_keys(Bookings::TYPES) as $type) {
                $pounds = $_POST['price'][$zone][$type] ?? '';
                $prices[$zone][$type] = is_string($pounds) && is_numeric($pounds) ? (int) round((float) $pounds * 100) : -1;
                if ($prices[$zone][$type] < 0 || $prices[$zone][$type] > 100000) {
                    $errors['price'] = 'Enter every price, from £0 to £1,000.';
                }
            }
        }
        if ($errors) {
            http_response_code(422);
            $this->eventPage($event + ['id' => $old['id'] ?? 0], $prices, $errors);
        }
        $eventId = $this->db->transaction(function () use ($old, $event, $prices): int {
            if ($old) {
                $eventId = (int) $old['id'];
                $this->db->run('UPDATE events SET ' . implode(' = ?, ', array_keys($event)) . ' = ? WHERE id = ?', [...array_values($event), $eventId]);
            } else {
                $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($event['title'])), '-') ?: 'event';
                if ($this->db->value('SELECT 1 FROM events WHERE site_id = ? AND slug = ?', [$this->site, $slug])) {
                    $slug = mb_substr($slug, 0, 70) . '-' . strtolower(Bookings::code(4));
                }
                $eventId = $this->db->insert('events', $event + ['site_id' => $this->site, 'slug' => mb_substr($slug, 0, 80), 'created_at' => now()]);
            }
            foreach ($prices as $zone => $types) {
                foreach ($types as $type => $pence) {
                    $this->db->run('REPLACE INTO prices (event_id, zone, ticket_type, pence) VALUES (?, ?, ?, ?)', [$eventId, $zone, $type, $pence]);
                }
            }
            return $eventId;
        });
        $this->web->log(($old ? 'Changed ' : 'Added ') . $event['title']);
        $this->web->say($old ? 'Saved.' : 'Event added. Now give it some dates.');
        $this->web->go("/staff/events/$eventId");
    }

    public function addDate(string $id): void
    {
        $event = $this->findEvent($id);
        $when = strtotime($this->web->post('date') . ' ' . $this->web->post('time'));
        try {
            if (!$when || $when <= time()) {
                throw new Problem('Choose a date and time in the future.');
            }
            $this->db->insert('performances', ['event_id' => $event['id'], 'starts_at' => date('Y-m-d H:i:s', $when)]);
            $this->web->log("Added {$event['title']} on " . date('j M Y, g:ia', $when));
            $this->web->say('Date added. It is on sale now.');
        } catch (Problem $problem) {
            $this->web->say($problem->getMessage(), 'bad');
        } catch (\PDOException $problem) {
            if (!Db::isDuplicate($problem)) {
                throw $problem;
            }
            $this->web->say('That date is already there.', 'bad');
        }
        $this->web->go("/staff/events/{$event['id']}#dates");
    }

    /** Calls a date off and refunds everybody who was coming. */
    public function cancelDate(string $id): void
    {
        $show = $this->db->one(
            'SELECT p.*, e.title FROM performances p JOIN events e ON e.id = p.event_id WHERE p.id = ? AND e.site_id = ? AND p.cancelled_at IS NULL',
            [(int) $id, $this->site],
        ) ?? $this->web->notFound();
        $this->db->run('UPDATE performances SET cancelled_at = ? WHERE id = ?', [now(), $show['id']]);
        $refunded = 0;
        $people = 0;
        foreach ($this->db->all("SELECT id FROM bookings WHERE performance_id = ? AND status IN ('confirmed', 'held')", [$show['id']]) as $booking) {
            try {
                $refunded += $this->bookings->cancel((int) $booking['id'], 'The park cancelled this date', byStaff: true);
                $people++;
            } catch (Problem) {
                // Already cancelled by its owner, or already through the gate.
            }
        }
        $this->web->log("Cancelled {$show['title']} on " . day($show['starts_at']) . ($people ? ' and refunded ' . plural($people, 'booking') : ''));
        $this->web->say('Date cancelled.' . ($people ? ' ' . plural($people, 'booking') . ' refunded, ' . gbp($refunded) . ' in all.' : ''));
        $this->web->go("/staff/events/{$show['event_id']}#dates");
    }

    /** @return array{0: string, 1: array} the WHERE clause for the current search */
    private function search(): array
    {
        $where = "b.site_id = ? AND b.status IN ('confirmed', 'cancelled')";
        $with = [$this->site];
        if ($q = $this->web->get('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (b.reference LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR e.title LIKE ?)';
            array_push($with, $like, $like, $like, $like);
        }
        if (in_array($status = $this->web->get('status'), ['confirmed', 'cancelled'], true)) {
            $where .= ' AND b.status = ?';
            $with[] = $status;
        }
        return [$where, $with];
    }

    private const FROM = 'FROM bookings b JOIN users u ON u.id = b.user_id JOIN performances p ON p.id = b.performance_id JOIN events e ON e.id = p.event_id';

    public function bookings(): void
    {
        [$where, $with] = $this->search();
        $count = (int) $this->db->value('SELECT COUNT(*) ' . self::FROM . " WHERE $where", $with);
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page = max(1, min($pages, (int) $this->web->get('page')));
        $this->web->page('staff/bookings', [
            'title' => 'Bookings', 'wide' => true, 'count' => $count, 'pages' => $pages, 'page' => $page,
            'bookings' => $this->db->all(
                'SELECT b.*, u.name, u.email, e.title AS event, p.starts_at, (SELECT COUNT(*) FROM tickets WHERE booking_id = b.id) AS seats '
                . self::FROM . " WHERE $where ORDER BY b.created_at DESC, b.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE,
                $with,
            ),
        ]);
    }

    public function export(): void
    {
        [$where, $with] = $this->search();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bookings-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\u{FEFF}");
        // A leading quote stops a spreadsheet running a name like "=1+1" as a formula.
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v;
        fputcsv($out, ['Reference', 'Status', 'Customer', 'Email', 'Event', 'Starts', 'Seats', 'Paid', 'Refunded', 'Booked'], escape: '');
        foreach ($this->db->all('SELECT b.*, u.name, u.email, e.title AS event, p.starts_at, (SELECT COUNT(*) FROM tickets WHERE booking_id = b.id) AS seats '
            . self::FROM . " WHERE $where ORDER BY b.created_at DESC", $with) as $b) {
            fputcsv($out, array_map($safe, [$b['reference'], $b['status'], $b['name'], $b['email'], $b['event'], $b['starts_at'], $b['seats'],
                number_format($b['total_pence'] / 100, 2, '.', ''), number_format($b['refund_pence'] / 100, 2, '.', ''), $b['created_at']]), escape: '');
        }
        exit;
    }

    private function findBooking(string $reference): array
    {
        return $this->db->one('SELECT b.*, u.name, u.email, u.phone, e.title AS event, e.venue, e.needs_adult, p.starts_at ' . self::FROM
            . ' WHERE b.reference = ? AND b.site_id = ?', [$reference, $this->site]) ?? $this->web->notFound();
    }

    public function booking(string $reference): void
    {
        $booking = $this->findBooking($reference);
        $this->web->page('staff/booking', ['title' => "Booking $reference", 'wide' => true, 'booking' => $booking,
            'tickets' => $this->db->all('SELECT * FROM tickets WHERE booking_id = ? ORDER BY id', [$booking['id']]),
            'payments' => $this->db->all('SELECT * FROM payments WHERE booking_id = ? ORDER BY id', [$booking['id']]),
            'hasPhoto' => (bool) $this->db->value('SELECT 1 FROM photos WHERE booking_id = ?', [$booking['id']])]);
    }

    public function cancelBooking(string $reference): void
    {
        $booking = $this->findBooking($reference);
        try {
            $refund = $this->bookings->cancel((int) $booking['id'], $this->web->post('reason') ?: 'Cancelled by staff', byStaff: true);
            $this->web->log("Cancelled booking $reference and refunded " . gbp($refund));
            $this->web->say('Cancelled. ' . gbp($refund) . ' refunded.');
        } catch (Problem $problem) {
            $this->web->say($problem->getMessage(), 'bad');
        }
        $this->web->go("/staff/bookings/$reference");
    }

    public function customers(): void
    {
        $q = $this->web->get('q');
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $this->web->page('staff/customers', ['title' => 'Customers', 'wide' => true, 'q' => $q, 'customers' => $this->db->all(
            "SELECT u.id, u.name, u.email, u.phone, u.is_active, u.created_at, COUNT(b.id) AS bookings, COALESCE(SUM(b.total_pence - b.refund_pence), 0) AS spent
             FROM users u LEFT JOIN bookings b ON b.user_id = u.id AND b.status IN ('confirmed', 'cancelled')
             WHERE u.site_id = ? AND u.role = 'customer' AND (u.name LIKE ? OR u.email LIKE ?)
             GROUP BY u.id, u.name, u.email, u.phone, u.is_active, u.created_at ORDER BY spent DESC, u.name LIMIT 100",
            [$this->site, $like, $like],
        )]);
    }

    public function toggleCustomer(string $id): void
    {
        $customer = $this->db->one("SELECT * FROM users WHERE id = ? AND site_id = ? AND role = 'customer'", [(int) $id, $this->site]) ?? $this->web->notFound();
        $this->db->run('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$customer['id']]);
        $did = $customer['is_active'] ? 'Blocked' : 'Unblocked';
        $this->web->log("$did {$customer['name']}");
        $this->web->say("$did {$customer['name']}.");
        $this->web->go('/staff/customers');
    }

    public function gate(?array $result = null): void
    {
        $this->web->page('staff/gate', ['title' => 'Gate', 'wide' => true, 'result' => $result, 'today' => $this->today(), 'tickets' => $this->db->all(
            "SELECT t.code, t.seat, t.ticket_type, t.checked_in_at, u.name, e.title, p.starts_at, b.reference FROM tickets t
             JOIN bookings b ON b.id = t.booking_id JOIN users u ON u.id = b.user_id
             JOIN performances p ON p.id = b.performance_id JOIN events e ON e.id = p.event_id
             WHERE b.site_id = ? AND b.status = 'confirmed' AND p.starts_at >= ? AND p.starts_at < ? ORDER BY p.starts_at, u.name, t.id",
            [$this->site, date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))],
        )]);
    }

    public function scan(): void
    {
        $this->gate($this->bookings->checkIn($this->site, $this->web->post('code', 40)));
    }
}
