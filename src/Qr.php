<?php
declare(strict_types=1);

namespace Park;

/**
 * Draws the QR code for a ticket. Ticket codes are short capitals and digits,
 * so one size is enough: version 2 (25 × 25), medium error correction,
 * alphanumeric mode, up to 38 characters.
 */
final class Qr
{
    private const SIZE = 25;
    private const DATA = 28;
    private const CHECK = 16;
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    public static function svg(string $text): string
    {
        $grid = self::grid($text);
        $path = '';
        foreach ($grid as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        $box = self::SIZE + 8;
        return "<svg class=\"qr\" viewBox=\"0 0 $box $box\" role=\"img\" aria-label=\"QR code for ticket " . e($text) . '" shape-rendering="crispEdges">'
            . "<rect width=\"$box\" height=\"$box\" fill=\"#fff\"/><path d=\"$path\" fill=\"#000\"/></svg>";
    }

    /** @return bool[][] true is a dark square */
    public static function grid(string $text): array
    {
        $n = self::SIZE;
        $grid = array_fill(0, $n, array_fill(0, $n, false));
        $fixed = $grid;
        $set = function (int $x, int $y, bool $dark) use (&$grid, &$fixed): void {
            $grid[$y][$x] = $dark;
            $fixed[$y][$x] = true;
        };

        // The three big corner squares, with their white borders.
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$ox, $oy]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $x = $ox + $dx;
                    $y = $oy + $dy;
                    if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) {
                        continue;
                    }
                    $ring = max(abs($dx - 3), abs($dy - 3));
                    $set($x, $y, $ring !== 2 && $ring !== 4);
                }
            }
        }
        // The small square, the dotted timing lines and the one always-dark module.
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $set(18 + $dx, 18 + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
        for ($i = 8; $i < $n - 8; $i++) {
            $set($i, 6, $i % 2 === 0);
            $set(6, $i, $i % 2 === 0);
        }
        $set(8, $n - 8, true);

        // Format: medium correction (00), mask 0 (000), already error-corrected.
        $format = 0b101010000010010;
        for ($i = 0; $i < 15; $i++) {
            $bit = (bool) (($format >> $i) & 1);
            // Copy one, round the top-left square.
            match (true) {
                $i < 6 => $set(8, $i, $bit),
                $i < 8 => $set(8, $i + 1, $bit),
                $i === 8 => $set(7, 8, $bit),
                default => $set(14 - $i, 8, $bit),
            };
            // Copy two, split between the other squares.
            $i < 8 ? $set($n - 1 - $i, 8, $bit) : $set(8, $n - 15 + $i, $bit);
        }

        // Data goes up and down in two-wide columns from the bottom right.
        $bits = self::bits($text);
        $next = 0;
        for ($right = $n - 1, $up = true; $right > 0; $right -= 2, $up = !$up) {
            if ($right === 6) {
                $right--;
            }
            for ($step = 0; $step < $n; $step++) {
                $y = $up ? $n - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if (!$fixed[$y][$x]) {
                        $bit = ($bits[$next++] ?? '0') === '1';
                        $grid[$y][$x] = $bit !== (($x + $y) % 2 === 0);
                    }
                }
            }
        }
        return $grid;
    }

    private static function bits(string $text): string
    {
        $length = strlen($text);
        if ($length > 38 || strspn($text, self::ALPHABET) !== $length) {
            throw new \InvalidArgumentException('This code is too long or uses unsupported characters.');
        }
        $bits = '0010' . sprintf('%09b', $length);
        for ($i = 0; $i < $length; $i += 2) {
            $a = strpos(self::ALPHABET, $text[$i]);
            $bits .= $i + 1 < $length
                ? sprintf('%011b', $a * 45 + strpos(self::ALPHABET, $text[$i + 1]))
                : sprintf('%06b', $a);
        }
        $bits .= str_repeat('0', min(4, self::DATA * 8 - strlen($bits)));
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0');
        $data = array_map('bindec', str_split($bits, 8));
        for ($i = 0; count($data) < self::DATA; $i++) {
            $data[] = $i % 2 === 0 ? 0xEC : 0x11;
        }
        $all = [...$data, ...self::check($data)];
        return implode('', array_map(fn (int $byte) => sprintf('%08b', $byte), $all));
    }

    /** Reed–Solomon error correction over GF(256). */
    private static function check(array $data): array
    {
        $exp = [];
        for ($i = 0, $x = 1; $i < 255; $i++) {
            $exp[$i] = $x;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        $log = array_flip($exp);
        $times = fn (int $a, int $b): int => $a && $b ? $exp[($log[$a] + $log[$b]) % 255] : 0;

        $generator = [1];
        for ($i = 0; $i < self::CHECK; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $g) {
                $next[$j] ^= $g;
                $next[$j + 1] ^= $times($g, $exp[$i]);
            }
            $generator = $next;
        }
        $rest = [...$data, ...array_fill(0, self::CHECK, 0)];
        for ($i = 0; $i < count($data); $i++) {
            $lead = $rest[$i];
            foreach ($generator as $j => $g) {
                $rest[$i + $j] ^= $times($g, $lead);
            }
        }
        return array_slice($rest, count($data));
    }
}
