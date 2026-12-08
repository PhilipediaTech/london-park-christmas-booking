<?php
declare(strict_types=1);

use Park\{Db, Demo, Photo, Qr, SeatMap, Season};

return [
    'no two seats overlap, and all are on the plan' => function () {
        foreach (array_keys(SeatMap::LAYOUTS) as $layout) {
            $map = SeatMap::get($layout);
            $seats = array_values($map['seats']);
            foreach ($seats as $i => $a) {
                same(true, $a['x'] > 2 && $a['x'] < 98 && $a['y'] > 5 && $a['y'] < $map['height'] - 1, "$layout {$a['label']}");
                for ($j = $i + 1; $j < count($seats); $j++) {
                    $gap = hypot($a['x'] - $seats[$j]['x'], $a['y'] - $seats[$j]['y']);
                    same(true, $gap > 4.5, "$layout: {$a['label']} and {$seats[$j]['label']} are $gap apart:");
                }
            }
        }
    },
    'there is something to book on every day of any year' => function () {
        for ($d = strtotime('2026-01-01 12:00'); $d < strtotime('2029-01-01'); $d = strtotime('+1 day', $d)) {
            foreach (Season::programme() as $slug => $event) {
                $ahead = 0;
                foreach (Season::years($d) as $year) {
                    $ahead += count(array_filter(Season::dates($event['when'], $year), fn ($s) => strtotime($s) > $d));
                }
                same(true, $ahead > 0, "$slug on " . date('Y-m-d', $d));
            }
        }
    },
    'stocks the season once' => function (Db $db) {
        $before = $db->value('SELECT COUNT(*) FROM performances');
        $db->run("DELETE FROM meta WHERE k LIKE 'season-%'");
        Season::ensurePublic($db);
        same($before, $db->value('SELECT COUNT(*) FROM performances'));
        same(6, (int) $db->value('SELECT COUNT(*) FROM events WHERE site_id = 1'));
    },
    'each demo is separate and cleans up after itself' => function (Db $db) {
        $a = Demo::start($db);
        $b = Demo::start($db);
        same(false, $a['site'] === $b['site']);
        same(6, (int) $db->value('SELECT COUNT(*) FROM events WHERE site_id = ?', [$b['site']]));
        $db->run('UPDATE sites SET expires_at = ? WHERE id = ?', ['2020-01-01', $a['site']]);
        Demo::start($db);
        same(0, (int) $db->value('SELECT COUNT(*) FROM users WHERE site_id = ?', [$a['site']]));
        same(0, (int) $db->value('SELECT COUNT(*) FROM bookings WHERE site_id = ?', [$a['site']]));
        same(true, (int) $db->value('SELECT COUNT(*) FROM bookings WHERE site_id = ?', [$b['site']]) > 50);
    },
    'demo money adds up' => function (Db $db) {
        $site = Demo::start($db)['site'];
        same(0, (int) $db->value(
            'SELECT COUNT(*) FROM bookings b WHERE b.site_id = ? AND (b.total_pence <> (SELECT SUM(pence) FROM tickets WHERE booking_id = b.id)
             OR b.total_pence - b.refund_pence <> (SELECT SUM(pence) FROM payments WHERE booking_id = b.id))',
            [$site],
        ));
    },
    'accepts photos and nothing else' => function () {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        same('image/png', Photo::check($png)['mime']);
        refused('not a photo', fn () => Photo::check('<?php echo 1;'));
        refused('not a photo', fn () => Photo::check('<svg onload="alert(1)"/>'));
        refused('not a photo', fn () => Photo::check(''));
        refused('too large', fn () => Photo::check($png . str_repeat('x', 1_000_000)));
    },
    'draws the same QR code every time' => function () {
        // This pattern was read back correctly by a separate QR reader.
        $rows = array_map(fn ($row) => implode('', array_map('intval', $row)), Qr::grid('ABCDEFGH23456789'));
        same('1111111001000010001111111', $rows[0]);
        same('1111111010001000101101101', $rows[24]);
        same(25, count($rows));
    },
    'writes money the British way' => function () {
        same('£12.50', gbp(1250));
        same('£1,200', gbp(120000));
        same('-£5', gbp(-500));
    },
    'shows visitors text, never their own HTML' => function () {
        same('&lt;b&gt;&quot;&#039;', e('<b>"\''));
    },
];
