<?php
declare(strict_types=1);

// Every request starts here.

if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . '/../public' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($file && is_file($file) && str_starts_with($file, realpath(__DIR__ . '/../public'))) {
        return false;
    }
}

require __DIR__ . '/../src/autoload.php';

ini_set('display_errors', '0');

try {
    Park\App::run(getenv('DATABASE_URL') ?: 'mysql://root@127.0.0.1:3306/london_park');
} catch (Throwable $problem) {
    error_log((string) $problem);
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code(503);
    header('Retry-After: 30');
    require __DIR__ . '/../views/trouble.php';
}
