<?php
declare(strict_types=1);

namespace Park;

/**
 * Where every seat is. A map is drawn on a plan 100 units wide; each seat has
 * the position of its centre, so the page and the tests share one source.
 */
final class SeatMap
{
    public const LAYOUTS = [
        'theatre' => 'Big Top theatre',
        'lawn' => 'Open-air lawn',
        'ballroom' => 'Ballroom',
        'lakeside' => 'Lakeside stand',
        'train' => 'Steam train',
    ];

    public const ZONES = ['row' => 'Seat only', 'table' => 'Seat with a table'];

    /** @return array{front: string, height: float, seats: array, shapes: array} */
    public static function get(string $layout): array
    {
        static $made = [];
        return $made[$layout] ??= match ($layout) {
            'theatre' => self::hall('Stage', rows: 8, perSide: 7, tables: 6, around: 6),
            'lawn' => self::hall('Santa’s stage', rows: 6, perSide: 6, tables: 8, around: 4),
            'ballroom' => self::hall('Dance floor', rows: 3, perSide: 7, tables: 12, around: 8),
            'lakeside' => self::hall('The lake', rows: 7, perSide: 6, tables: 4, around: 4),
            'train' => self::train(),
            default => throw new \InvalidArgumentException("Unknown layout $layout"),
        };
    }

    public static function capacity(string $layout): int
    {
        return count(self::get($layout)['seats']);
    }

    private static function hall(string $front, int $rows, int $perSide, int $tables, int $around): array
    {
        $seats = [];
        $shapes = [];
        $y = 13.0;

        for ($r = 0; $r < $rows; $r++) {
            $letter = chr(65 + $r);
            for ($n = 1; $n <= $perSide * 2; $n++) {
                $fromMiddle = $n <= $perSide ? $perSide - $n + 0.5 : $n - $perSide - 0.5;
                $x = 3 + $fromMiddle * 5.4;
                $seats["$letter$n"] = [
                    'zone' => 'row',
                    'x' => round(50 + ($n <= $perSide ? -$x : $x), 2),
                    'y' => round($y + $r * 5.6 - ($fromMiddle ** 2) * 0.075, 2), // a gentle curve
                    'label' => "Row $letter, seat $n",
                    'line' => $r * 2 + ($n <= $perSide ? 0 : 1),
                ];
            }
        }
        $y += $rows * 5.6 + 7;

        $perLine = match (true) {
            $tables % 4 === 0 => 4,
            default => 3,
        };
        $ring = $around > 6 ? 8.0 : 6.8;
        for ($t = 0; $t < $tables; $t++) {
            $cx = 50 + (($t % $perLine) - ($perLine - 1) / 2) * 22.5;
            $cy = $y + $ring - 4 + intdiv($t, $perLine) * ($ring * 2 + 6.5);
            $name = 'T' . ($t + 1);
            $shapes[] = ['kind' => 'table', 'x' => $cx, 'y' => $cy, 'r' => $ring - 3.2, 'label' => (string) ($t + 1)];
            for ($n = 1; $n <= $around; $n++) {
                $angle = 2 * M_PI * ($n - 1) / $around - M_PI / 2;
                $seats["$name-$n"] = [
                    'zone' => 'table',
                    'x' => round($cx + cos($angle) * $ring, 2),
                    'y' => round($cy + sin($angle) * $ring, 2),
                    'label' => 'Table ' . ($t + 1) . ", seat $n",
                    'line' => 1000 + $t,
                ];
            }
        }
        $height = $y + (int) ceil($tables / $perLine) * ($ring * 2 + 6.5) - 4;
        return ['front' => $front, 'height' => round($height, 2), 'seats' => $seats, 'shapes' => $shapes];
    }

    /** Four coaches seen from above, engine at the left. The last two have tables. */
    private static function train(): array
    {
        $seats = [];
        $shapes = [];
        for ($c = 1; $c <= 4; $c++) {
            $top = 12 + ($c - 1) * 31;
            $zone = $c <= 2 ? 'row' : 'table';
            $shapes[] = ['kind' => 'coach', 'x' => 2, 'y' => $top, 'w' => 96, 'h' => 26, 'label' => "Coach $c"];
            for ($col = 1; $col <= 12; $col++) {
                $gap = $zone === 'table' ? intdiv($col - 1, 2) * 3.4 : 0;
                $step = $zone === 'table' ? 5.6 : 7.2;
                $x = 12.5 + ($col - 1) * $step + $gap;
                foreach (['A', 'B', 'C', 'D'] as $i => $side) {
                    $seats["$c-$col$side"] = [
                        'zone' => $zone,
                        'x' => round($x, 2),
                        'y' => round($top + 4.5 + $i * 5 + ($i > 1 ? 2.4 : 0), 2),
                        'label' => "Coach $c, seat $col$side",
                        'line' => $c * 10 + $i,
                    ];
                }
                if ($zone === 'table' && $col % 2 === 1) {
                    foreach ([4.5, 16.9] as $dy) {
                        $shapes[] = ['kind' => 'bay', 'x' => $x + 2.3, 'y' => $top + $dy - 1.5, 'w' => 1, 'h' => 8, 'label' => ''];
                    }
                }
            }
        }
        return ['front' => 'Engine', 'height' => 134.0, 'seats' => $seats, 'shapes' => $shapes];
    }
}
