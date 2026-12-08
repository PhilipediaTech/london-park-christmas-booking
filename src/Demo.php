<?php
declare(strict_types=1);

namespace Park;

/**
 * A private copy of the park for each person trying it out: their own events,
 * customers and sales, as a visitor and as staff. It is deleted after a day.
 */
final class Demo
{
    private const HOURS = 24;
    private const PEOPLE = ['Amara Okafor', 'Ben Whitlock', 'Chloe Martins', 'Dev Patel', 'Eilidh Fraser', 'Farah Aziz',
        'George Tan', 'Hannah Boateng', 'Ivan Petrov', 'Joy Adeyemi', 'Kieran Walsh', 'Leila Haddad', 'Marcus Bell', 'Nia Evans'];

    /** @return array{site: int, visitor: int, staff: int} */
    public static function start(Db $db): array
    {
        self::clearOld($db);
        return $db->transaction(function () use ($db): array {
            $site = $db->insert('sites', ['kind' => 'demo', 'created_at' => now(), 'expires_at' => self::at('+' . self::HOURS . ' hours')]);
            $visitor = $db->insert('users', ['site_id' => $site, 'email' => 'visitor@demo.example', 'name' => 'Alex Morgan',
                'phone' => '020 7946 0100', 'created_at' => self::at('-40 days')]);
            $staff = $db->insert('users', ['site_id' => $site, 'email' => 'staff@demo.example', 'name' => 'Sam Rivers',
                'role' => 'staff', 'created_at' => self::at('-400 days')]);
            Season::fill($db, $site);
            self::sales($db, $site, $visitor);
            return ['site' => $site, 'visitor' => $visitor, 'staff' => $staff];
        });
    }

    private static function sales(Db $db, int $site, int $visitor): void
    {
        $people = [];
        foreach (self::PEOPLE as $i => $name) {
            $people[] = ['site_id' => $site, 'email' => strtolower(strtr($name, ' ', '.')) . '@mail.example', 'name' => $name,
                'phone' => sprintf('020 7946 %04d', 200 + $i * 37), 'created_at' => self::at('-' . (30 + $i * 3) . ' days')];
        }
        $db->insertMany('users', $people);
        $customers = array_column($db->all("SELECT id FROM users WHERE site_id = ? AND role = 'customer' AND id <> ?", [$site, $visitor]), 'id');

        // One ride today, whatever the date, so there is always a gate to run.
        $train = $db->one('SELECT * FROM events WHERE site_id = ? AND poster = ?', [$site, 'train']);
        $tonight = date('H') < 19 ? date('Y-m-d 19:30:00') : date('Y-m-d 23:30:00');
        $db->run('INSERT IGNORE INTO performances (event_id, starts_at) VALUES (?, ?)', [$train['id'], $tonight]);

        $shows = $db->all(
            'SELECT p.id, p.starts_at, e.id AS event_id, e.layout, e.needs_adult, e.poster FROM performances p
             JOIN events e ON e.id = p.event_id WHERE e.site_id = ? ORDER BY p.starts_at',
            [$site],
        );
        $prices = [];
        foreach ($db->all('SELECT p.* FROM prices p JOIN events e ON e.id = p.event_id WHERE e.site_id = ?', [$site]) as $p) {
            $prices[$p['event_id']][$p['zone']][$p['ticket_type']] = (int) $p['pence'];
        }
        $byPoster = [];
        foreach ($shows as $show) {
            $byPoster[$show['poster']][] = $show;
        }
        $todayShow = array_values(array_filter($byPoster['train'], fn ($s) => $s['starts_at'] === $tonight))[0];
        $carol = $byPoster['carols'][min(2, count($byPoster['carols'] ?? []) - 1)];

        // Everything below is made in memory first, then saved in a few large inserts.
        $taken = [];
        $plan = [];
        $add = function (array $show, int $user, int $size, int $daysAgo, string $status = 'confirmed') use (&$taken, &$plan, $prices): void {
            $seats = self::together($show, $size, $taken[$show['id']] ?? []);
            $tickets = [];
            foreach ($seats as $i => [$seat, $zone]) {
                $taken[$show['id']][$seat] = true;
                $type = $i === 0 || random_int(0, 9) < 5 ? 'adult' : (random_int(0, 2) ? 'child' : 'senior');
                $tickets[] = ['performance_id' => $show['id'], 'seat' => $seat, 'zone' => $zone, 'ticket_type' => $type,
                    'pence' => $prices[$show['event_id']][$zone][$type], 'code' => Bookings::code(16),
                    'live' => $status === 'confirmed' ? 1 : null, 'checked_in_at' => null];
            }
            $plan['LCP-' . Bookings::code(6)] = compact('show', 'user', 'daysAgo', 'status', 'tickets');
        };
        $add($todayShow, $visitor, 3, 6);
        $add($carol, $visitor, 2, 12);
        for ($i = 0; $i < 9; $i++) {
            $add($todayShow, $customers[$i], random_int(2, 5), random_int(1, 13));
        }
        for ($i = 0; $i < 170; $i++) {
            $choices = $byPoster[array_rand($byPoster)];
            $show = $choices[random_int(0, min(4, count($choices) - 1))];
            $add($show, $customers[array_rand($customers)], random_int(2, 7), self::recent(), $i % 19 === 18 ? 'cancelled' : 'confirmed');
        }

        $rows = [];
        foreach ($plan as $reference => $b) {
            $when = self::at("-{$b['daysAgo']} days -" . random_int(10, 600) . ' minutes');
            $total = array_sum(array_column($b['tickets'], 'pence'));
            $gone = $b['status'] === 'cancelled';
            $plan[$reference]['when'] = $when;
            $plan[$reference]['total'] = $total;
            $rows[] = ['site_id' => $site, 'user_id' => $b['user'], 'performance_id' => $b['show']['id'], 'reference' => $reference,
                'status' => $b['status'], 'total_pence' => $total, 'refund_pence' => $gone ? $total : 0, 'created_at' => $when,
                'paid_at' => $when, 'cancelled_at' => $gone ? now() : null, 'cancel_reason' => $gone ? 'Plans changed' : ''];
        }
        $db->insertMany('bookings', $rows);
        $ids = array_column($db->all('SELECT id, reference FROM bookings WHERE site_id = ?', [$site]), 'id', 'reference');

        $tickets = [];
        $payments = [];
        $photos = [];
        $arrived = 0;
        foreach ($plan as $reference => $b) {
            $id = $ids[$reference];
            $pay = ['booking_id' => $id, 'card_last4' => '4242', 'created_at' => $b['when']];
            $payments[] = $pay + ['kind' => 'charge', 'pence' => $b['total'], 'receipt' => 'PAY-' . Bookings::code(10)];
            if ($b['status'] === 'cancelled') {
                $payments[] = $pay + ['kind' => 'refund', 'pence' => -$b['total'], 'receipt' => 'REF-' . Bookings::code(10)];
            } elseif ($b['show']['needs_adult']) {
                $photos[] = ['booking_id' => $id] + self::samplePhoto();
            }
            $early = $b['show']['id'] === $todayShow['id'] && $b['user'] !== $visitor && $arrived++ < 4;
            foreach ($b['tickets'] as $ticket) {
                $tickets[] = ['booking_id' => $id, 'checked_in_at' => $early ? self::at('-' . random_int(2, 20) . ' minutes') : null] + $ticket;
            }
        }
        $db->insertMany('tickets', $tickets);
        $db->insertMany('payments', $payments);
        $db->insertMany('photos', $photos);
        $db->insertMany('activity', [
            ['site_id' => $site, 'who' => 'Sam Rivers', 'what' => 'Opened the gate for the Sweeney Steam Train Special', 'created_at' => self::at('-25 minutes')],
            ['site_id' => $site, 'who' => 'Sam Rivers', 'what' => 'Changed the prices for Carols by Candlelight', 'created_at' => self::at('-2 days')],
        ]);
    }

    /** Finds neighbouring free seats, the way a real party would sit. */
    private static function together(array $show, int $size, array $taken): array
    {
        $lines = [];
        foreach (SeatMap::get($show['layout'])['seats'] as $code => $seat) {
            $lines[$seat['line']][] = [(string) $code, $seat['zone']];
        }
        for ($try = 0; $try < 60; $try++) {
            $line = $lines[array_rand($lines)];
            if (count($line) < $size) {
                continue;
            }
            $group = array_slice($line, random_int(0, count($line) - $size), $size);
            if (!array_filter($group, fn ($s) => isset($taken[$s[0]]))) {
                return $group;
            }
        }
        $free = array_filter(array_merge(...$lines), fn ($s) => !isset($taken[$s[0]]));
        return array_slice(array_values($free), 0, $size);
    }

    /** More sales lately than four weeks ago. */
    private static function recent(): int
    {
        return min(random_int(0, 27), random_int(0, 60));
    }

    public static function samplePhoto(): array
    {
        return ['mime' => 'sample', 'data' => ''];
    }

    private static function clearOld(Db $db): void
    {
        $db->run("DELETE FROM sites WHERE kind = 'demo' AND expires_at < ? LIMIT 5", [now()]);
    }

    private static function at(string $when): string
    {
        return date('Y-m-d H:i:s', strtotime($when));
    }
}
