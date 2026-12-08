<?php
declare(strict_types=1);

use Park\Bookings;
use Park\Db;

const CARD = ['number' => '4242 4242 4242 4242', 'expiry' => '12/40', 'cvc' => '123'];

function person(Db $db): int
{
    static $n = 0;
    return $db->insert('users', ['site_id' => 1, 'email' => 'p' . ++$n . '@mail.example', 'name' => "Person $n", 'created_at' => now()]);
}

/** A new, empty date for an event. */
function showOf(Db $db, string $poster = 'carols', string $when = '+10 days'): int
{
    static $n = 0;
    $event = $db->value('SELECT id FROM events WHERE site_id = 1 AND poster = ?', [$poster]);
    return $db->insert('performances', ['event_id' => $event, 'starts_at' => date('Y-m-d H:i:s', strtotime($when) + ++$n)]);
}

function idOf(Db $db, string $reference): int
{
    return (int) $db->value('SELECT id FROM bookings WHERE reference = ?', [$reference]);
}

function bought(Db $db, int $show, array $seats, ?int $who = null): int
{
    $b = new Bookings($db);
    $id = idOf($db, $b->hold(1, $who ?? person($db), $show, $seats));
    $b->pay($id, CARD, ['mime' => 'sample', 'data' => '']);
    return $id;
}

return [
    'adds up the right price for each seat and person' => function (Db $db) {
        $id = idOf($db, (new Bookings($db))->hold(1, person($db), showOf($db), ['A1' => 'adult', 'A2' => 'child', 'T1-1' => 'senior']));
        same(2500 + 1250 + 3500, (int) $db->value('SELECT total_pence FROM bookings WHERE id = ?', [$id]));
    },
    'will not sell a seat twice' => function (Db $db) {
        $show = showOf($db);
        bought($db, $show, ['B1' => 'adult']);
        refused('took one of those seats', fn () => (new Bookings($db))->hold(1, person($db), $show, ['B1' => 'adult']));
    },
    'keeps nothing when one seat of several is gone' => function (Db $db) {
        $show = showOf($db);
        bought($db, $show, ['B2' => 'adult']);
        refused('took one', fn () => (new Bookings($db))->hold(1, person($db), $show, ['B1' => 'adult', 'B2' => 'adult']));
        same(['B2'], (new Bookings($db))->takenSeats($show));
    },
    'gives a seat to exactly one of six people who ask at the same instant' => function (Db $db) {
        $show = showOf($db);
        $at = microtime(true) + 1.5;
        $racers = [];
        for ($i = 0; $i < 6; $i++) {
            $process = proc_open([PHP_BINARY, __DIR__ . '/grab.php', $GLOBALS['url'], (string) person($db), (string) $show, (string) $at], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $racers[] = [$process, $pipes[1], $pipes[2]];
        }
        $said = array_map(fn ($r) => stream_get_contents($r[1]) . stream_get_contents($r[2]), $racers);
        sort($said);
        same(['got it', 'too late', 'too late', 'too late', 'too late', 'too late'], $said);
        same(2, count((new Bookings($db))->takenSeats($show)));
    },
    'allows eight seats and refuses nine' => function (Db $db) {
        $seats = fn (int $n) => array_fill_keys(array_map(fn ($i) => "A$i", range(1, $n)), 'adult');
        (new Bookings($db))->hold(1, person($db), showOf($db), $seats(8));
        refused('up to 8', fn () => (new Bookings($db))->hold(1, person($db), showOf($db), $seats(9)));
    },
    'refuses a seat or ticket that does not exist' => function (Db $db) {
        refused('does not exist', fn () => (new Bookings($db))->hold(1, person($db), showOf($db), ['Z99' => 'adult']));
        refused('adult, child or senior', fn () => (new Bookings($db))->hold(1, person($db), showOf($db), ['A1' => 'free']));
        refused('at least one seat', fn () => (new Bookings($db))->hold(1, person($db), showOf($db), []));
    },
    'insists on an adult at family events' => function (Db $db) {
        refused('adult ticket', fn () => (new Bookings($db))->hold(1, person($db), showOf($db, 'party'), ['A1' => 'child']));
        (new Bookings($db))->hold(1, person($db), showOf($db, 'carols'), ['A1' => 'child']);
    },
    'refuses a date that has started or been called off' => function (Db $db) {
        refused('already started', fn () => (new Bookings($db))->hold(1, person($db), showOf($db, 'carols', '-1 hour'), ['A1' => 'adult']));
        $show = showOf($db);
        $db->run('UPDATE performances SET cancelled_at = ? WHERE id = ?', [now(), $show]);
        refused('no longer on sale', fn () => (new Bookings($db))->hold(1, person($db), $show, ['A1' => 'adult']));
    },
    'cannot reach into another site' => function (Db $db) {
        refused('no longer on sale', fn () => (new Bookings($db))->hold(999, person($db), showOf($db), ['A1' => 'adult']));
    },
    'puts seats back on sale when ten minutes run out' => function (Db $db) {
        $show = showOf($db);
        $b = new Bookings($db);
        $id = idOf($db, $b->hold(1, person($db), $show, ['C1' => 'adult']));
        $db->run('UPDATE bookings SET held_until = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 5), $id]);
        same([], $b->takenSeats($show));
        refused('ran out', fn () => $b->pay($id, CARD));
        $b->hold(1, person($db), $show, ['C1' => 'adult']);
        same(['C1'], $b->takenSeats($show));
    },
    'lets somebody change their mind about seats before paying' => function (Db $db) {
        $show = showOf($db);
        $who = person($db);
        $b = new Bookings($db);
        $b->hold(1, $who, $show, ['D1' => 'adult']);
        $b->hold(1, $who, $show, ['D1' => 'adult', 'D2' => 'adult']);
        same(2, count($b->takenSeats($show)));
    },
    'charges once however many times you press pay' => function (Db $db) {
        $id = bought($db, showOf($db), ['A1' => 'adult']);
        (new Bookings($db))->pay($id, CARD);
        same(1, (int) $db->value('SELECT COUNT(*) FROM payments WHERE booking_id = ?', [$id]));
    },
    'takes only test cards, and never stores the number' => function (Db $db) {
        refused('test cards', fn () => Bookings::checkCard('5555555555554444', '12/40', '123'));
        refused('declined', fn () => Bookings::checkCard(Bookings::CARD_DECLINED, '12/40', '123'));
        refused('future', fn () => Bookings::checkCard(Bookings::CARD_OK, '01/20', '123'));
        refused('three digits', fn () => Bookings::checkCard(Bookings::CARD_OK, '12/40', '12'));
        $id = bought($db, showOf($db), ['A1' => 'adult']);
        same('4242', $db->value('SELECT card_last4 FROM payments WHERE booking_id = ?', [$id]));
    },
    'keeps the seats after a card is declined' => function (Db $db) {
        $b = new Bookings($db);
        $show = showOf($db);
        $id = idOf($db, $b->hold(1, person($db), $show, ['A1' => 'adult']));
        refused('declined', fn () => $b->pay($id, ['number' => Bookings::CARD_DECLINED] + CARD));
        same(['A1'], $b->takenSeats($show));
        $b->pay($id, CARD);
    },
    'asks for a photo at family events' => function (Db $db) {
        $b = new Bookings($db);
        $id = idOf($db, $b->hold(1, person($db), showOf($db, 'party'), ['A1' => 'adult']));
        refused('photo', fn () => $b->pay($id, CARD));
    },
    'refunds everything, half or nothing, by the hour' => function () {
        $now = strtotime('2026-12-10 12:00');
        same(1001, Bookings::refund(1001, '2026-12-11 12:00:00', $now));
        same(500, Bookings::refund(1001, '2026-12-11 11:59:00', $now));
        same(500, Bookings::refund(1001, '2026-12-11 00:00:00', $now));
        same(0, Bookings::refund(1001, '2026-12-10 23:59:00', $now));
    },
    'cancelling refunds, frees the seats and deletes the photo' => function (Db $db) {
        $show = showOf($db, 'party');
        $id = bought($db, $show, ['A1' => 'adult']);
        same(1, (int) $db->value('SELECT COUNT(*) FROM photos WHERE booking_id = ?', [$id]));
        same(2000, (new Bookings($db))->cancel($id, 'ill'));
        same([], (new Bookings($db))->takenSeats($show));
        same(0, (int) $db->value('SELECT COUNT(*) FROM photos WHERE booking_id = ?', [$id]));
        same(0, (int) $db->value('SELECT SUM(pence) FROM payments WHERE booking_id = ?', [$id]));
        refused('already cancelled', fn () => (new Bookings($db))->cancel($id, 'again'));
        bought($db, $show, ['A1' => 'adult']);
    },
    'does not pay back somebody who never paid' => function (Db $db) {
        $b = new Bookings($db);
        same(0, $b->cancel(idOf($db, $b->hold(1, person($db), showOf($db), ['A1' => 'adult'])), 'x'));
    },
    'staff always refund in full' => function (Db $db) {
        $id = bought($db, showOf($db, 'carols', '+2 hours'), ['A1' => 'adult']);
        same(2500, (new Bookings($db))->cancel($id, 'snow', byStaff: true));
    },
    'lets a ticket in once, on its own day, at its own park' => function (Db $db) {
        $b = new Bookings($db);
        $tonight = showOf($db);
        $id = bought($db, $tonight, ['A1' => 'adult']);
        $code = $db->value('SELECT code FROM tickets WHERE booking_id = ?', [$id]);
        same('Wrong day', substr($b->checkIn(1, $code)['title'], 0, 9));
        $db->run('UPDATE performances SET starts_at = ? WHERE id = ?', [date('Y-m-d 23:59:30'), $tonight]);
        same('Not one of our tickets', $b->checkIn(2, $code)['title']);
        same(true, $b->checkIn(1, strtolower(implode(' ', str_split($code, 4))))['ok']);
        same('Already used', substr($b->checkIn(1, $code)['title'], 0, 12));
        refused('already come in', fn () => $b->cancel($id, 'x', byStaff: true));
    },
    'turns away a cancelled ticket' => function (Db $db) {
        $id = bought($db, showOf($db), ['A1' => 'adult']);
        $code = $db->value('SELECT code FROM tickets WHERE booking_id = ?', [$id]);
        (new Bookings($db))->cancel($id, 'x');
        same('Not valid: booking cancelled', (new Bookings($db))->checkIn(1, $code)['title']);
    },
];
