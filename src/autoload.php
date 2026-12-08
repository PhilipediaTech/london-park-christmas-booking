<?php
declare(strict_types=1);

date_default_timezone_set('Europe/London');

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Park\\')) {
        $file = __DIR__ . '/' . strtr(substr($class, 5), '\\', '/') . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/support.php';
