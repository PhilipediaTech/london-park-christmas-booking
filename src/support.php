<?php
declare(strict_types=1);

/** Small helpers used everywhere, including in views. */

function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gbp(int $pence): string
{
    $sign = $pence < 0 ? '-' : '';
    $pence = abs($pence);
    return $sign . '£' . ($pence % 100 === 0 ? number_format($pence / 100) : number_format($pence / 100, 2));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function day(string $when): string
{
    return date('D j M Y', strtotime($when));
}

function clock(string $when): string
{
    return date('g:ia', strtotime($when));
}

function plural(int $n, string $one, ?string $many = null): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?? $one . 's'));
}

/** Asset address with a version, so browsers pick up new files at once. */
function asset(string $path): string
{
    $file = __DIR__ . '/../public/assets/' . $path;
    return '/assets/' . $path . '?v=' . (is_file($file) ? substr(md5_file($file), 0, 8) : '0');
}
