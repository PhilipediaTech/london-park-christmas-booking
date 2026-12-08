<?php
declare(strict_types=1);

namespace Park;

/** The Christmas programme, and the dates it runs on each year. */
final class Season
{
    /** Next year goes on sale on 15 December, so there is always something to book. */
    private const NEXT_YEAR_FROM = '12-15';

    /** @return array<string, array> */
    public static function programme(): array
    {
        return [
            'carols-by-candlelight' => [
                'title' => 'Carols by Candlelight',
                'summary' => 'Sixty voices, a brass band and a tent full of candles.',
                'description' => "The London Community Choir fills the Big Top with the carols everybody knows, and one or two worth learning. The brass band plays from seven, so come early for mulled apple juice.\n\nWords are printed on the back of your ticket. Singing is encouraged, talent is not required.",
                'venue' => 'The Big Top', 'layout' => 'theatre', 'poster' => 'carols', 'minutes' => 90, 'needs_adult' => 0,
                'prices' => [2500, 1250, 2000, 4500, 2250, 3500],
                'when' => ['12-03', '12-22', [4, 5, 6], ['19:00']],
            ],
            'santas-winter-wonderland' => [
                'title' => 'Santa’s Winter Wonderland',
                'summary' => 'Reindeer, a letter-writing hut and a word with the man himself.',
                'description' => "Meet Santa on the Great Lawn, feed the reindeer and post your letter from the North Pole hut. Every child goes home with a small wooden toy made in the park workshop.\n\nIt is all outdoors, so wrap up. Table seats are under cover with a blanket and hot chocolate.",
                'venue' => 'The Great Lawn', 'layout' => 'lawn', 'poster' => 'santa', 'minutes' => 120, 'needs_adult' => 1,
                'prices' => [3000, 1500, 2500, 5000, 2500, 4000],
                'when' => ['11-28', '12-24', [6, 7], ['10:30', '14:00']],
            ],
            'sweeney-steam-train' => [
                'title' => 'Sweeney Steam Train Special',
                'summary' => 'Four coaches, one steam engine and mince pies on board.',
                'description' => "Our 1924 engine pulls four restored coaches twice round the park, through the lantern tunnel and over the lake bridge. Mince pies and cocoa come round on the trolley.\n\nCoaches 3 and 4 have tables, with a warm supper included.",
                'venue' => 'Sweeney Station', 'layout' => 'train', 'poster' => 'train', 'minutes' => 75, 'needs_adult' => 1,
                'prices' => [3500, 1800, 2800, 5500, 2800, 4500],
                'when' => ['12-04', '12-23', [5, 6, 7], ['16:00']],
            ],
            'lakeside-lantern-regatta' => [
                'title' => 'Lakeside Lantern Regatta',
                'summary' => 'Two hundred lit boats cross the lake as the sun goes down.',
                'description' => "Rowing boats, paddle boards and one very slow pedalo, all covered in lanterns, race across the lake at dusk. Vote for the best-dressed boat from your seat.\n\nThe stand is uncovered. Table seats are on the boathouse deck, beside the fire pits.",
                'venue' => 'The Boathouse', 'layout' => 'lakeside', 'poster' => 'regatta', 'minutes' => 100, 'needs_adult' => 1,
                'prices' => [2200, 1100, 1800, 4000, 2500, 3200],
                'when' => ['11-28', '12-21', [6, 7], ['15:30']],
            ],
            'childrens-christmas-party' => [
                'title' => 'Children’s Christmas Party',
                'summary' => 'Musical statues, a magician and a present for every child.',
                'description' => "Two hours of party games, a magician who has never once found the right card, and tea with crackers. Best for ages 3 to 10.\n\nSit at a table if you would like the party tea brought to you.",
                'venue' => 'The Glasshouse', 'layout' => 'ballroom', 'poster' => 'party', 'minutes' => 120, 'needs_adult' => 1,
                'prices' => [2000, 1500, 1800, 3500, 2500, 3000],
                'when' => ['12-05', '12-23', [6, 7], ['11:00']],
            ],
            'new-years-eve-gala' => [
                'title' => 'New Year’s Eve Gala',
                'summary' => 'A big band, a late supper and fireworks over the lake.',
                'description' => "Dance to a fifteen-piece band in the Glasshouse, then step out to the lawn for the fireworks at midnight. A glass of something fizzy is included.\n\nThe night before is the Swing Rehearsal: same band, same floor, home by eleven.",
                'venue' => 'The Glasshouse', 'layout' => 'ballroom', 'poster' => 'gala', 'minutes' => 240, 'needs_adult' => 0,
                'prices' => [7500, 4000, 6000, 12000, 6000, 9500],
                'when' => ['12-30', '12-31', [1, 2, 3, 4, 5, 6, 7], ['20:30']],
            ],
        ];
    }

    /** @return int[] the Christmases on sale at this moment */
    public static function years(int $now): array
    {
        $year = (int) date('Y', $now);
        return date('m-d', $now) >= self::NEXT_YEAR_FROM ? [$year, $year + 1] : [$year];
    }

    /** @return string[] start times, e.g. 2026-12-18 19:00:00 */
    public static function dates(array $when, int $year): array
    {
        [$from, $to, $weekdays, $times] = $when;
        $dates = [];
        for ($d = strtotime("$year-$from 12:00"); date('m-d', $d) <= $to && date('Y', $d) == $year; $d = strtotime('+1 day', $d)) {
            if (in_array((int) date('N', $d), $weekdays, true)) {
                foreach ($times as $time) {
                    $dates[] = date('Y-m-d ', $d) . "$time:00";
                }
            }
        }
        return $dates;
    }

    /** Adds the events to a site, with every date still to come. */
    public static function fill(Db $db, int $siteId, ?int $now = null): void
    {
        $now ??= time();
        $prices = [];
        $shows = [];
        foreach (self::programme() as $slug => $event) {
            $eventId = $db->value('SELECT id FROM events WHERE site_id = ? AND slug = ?', [$siteId, $slug]);
            if (!$eventId) {
                $eventId = $db->insert('events', [
                    'site_id' => $siteId, 'slug' => $slug, 'title' => $event['title'], 'summary' => $event['summary'],
                    'description' => $event['description'], 'venue' => $event['venue'], 'layout' => $event['layout'],
                    'poster' => $event['poster'], 'minutes' => $event['minutes'], 'needs_adult' => $event['needs_adult'],
                    'created_at' => now(),
                ]);
                $i = 0;
                foreach (['row', 'table'] as $zone) {
                    foreach (['adult', 'child', 'senior'] as $type) {
                        $prices[] = ['event_id' => $eventId, 'zone' => $zone, 'ticket_type' => $type, 'pence' => $event['prices'][$i++]];
                    }
                }
            }
            $known = array_column($db->all('SELECT starts_at FROM performances WHERE event_id = ?', [$eventId]), 'starts_at');
            foreach (self::years($now) as $year) {
                foreach (self::dates($event['when'], $year) as $startsAt) {
                    if (strtotime($startsAt) > $now && !in_array($startsAt, $known, true)) {
                        $shows[] = ['event_id' => $eventId, 'starts_at' => $startsAt];
                    }
                }
            }
        }
        if ($prices) {
            $db->insertMany('prices', $prices);
        }
        if ($shows) {
            $db->insertMany('performances', $shows);
        }
    }

    /** Keeps the public site stocked. Only the first visitor of a new season does the work. */
    public static function ensurePublic(Db $db): void
    {
        $latest = 'season-' . max(self::years(time()));
        if ($db->value('SELECT v FROM meta WHERE k = ?', [$latest])) {
            return;
        }
        $db->transaction(function () use ($db, $latest): void {
            if ($db->run("INSERT IGNORE INTO meta (k, v) VALUES (?, 'ready')", [$latest])) {
                self::fill($db, 1);
            }
        });
    }
}
