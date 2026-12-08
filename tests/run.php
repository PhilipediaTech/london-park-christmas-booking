<?php
declare(strict_types=1);

// Runs every test against a real MySQL database:
//   TEST_DATABASE_URL=mysql://root@127.0.0.1:3306/park_test php tests/run.php

require __DIR__ . '/../src/autoload.php';

$url = getenv('TEST_DATABASE_URL') ?: 'mysql://root@127.0.0.1:3306/park_test';
if (!str_contains($url, '_test')) {
    exit("The test database's name must end in _test, because it is wiped.\n");
}
$GLOBALS['url'] = $url;
$db = Park\Db::connect($url);
$db->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($db->all('SHOW TABLES') as $row) {
    $db->pdo->exec('DROP TABLE `' . reset($row) . '`');
}
$db->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
$db->ensureSchema();
Park\Season::ensurePublic($db);
$GLOBALS['db'] = $db;

function same(mixed $wanted, mixed $got, string $what = ''): void
{
    if ($wanted !== $got) {
        throw new Exception(trim("$what wanted " . var_export($wanted, true) . ', got ' . var_export($got, true)));
    }
}

function refused(string $because, callable $work): void
{
    try {
        $work();
    } catch (Park\Problem $problem) {
        if (!str_contains($problem->getMessage(), $because)) {
            throw new Exception("refused, but said: {$problem->getMessage()}");
        }
        return;
    }
    throw new Exception("should have been refused ($because)");
}

$passed = 0;
$failed = 0;
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    echo "\n", basename($file, 'Test.php'), "\n";
    foreach (require $file as $name => $test) {
        try {
            $test($db);
            $passed++;
            echo "  ok    $name\n";
        } catch (Throwable $problem) {
            $failed++;
            echo "  FAIL  $name\n        {$problem->getMessage()} ({$problem->getFile()}:{$problem->getLine()})\n";
        }
    }
}
echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
