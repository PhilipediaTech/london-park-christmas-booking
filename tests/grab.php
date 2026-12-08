<?php
// One of several customers racing for the same seat. Started by BookingsTest.
require __DIR__ . '/../src/autoload.php';
[, $url, $user, $show, $at] = $argv;
$db = Park\Db::connect($url);
while (microtime(true) < (float) $at) {
    usleep(200);
}
try {
    (new Park\Bookings($db))->hold(1, (int) $user, (int) $show, ['A1' => 'adult', 'A2' => 'adult']);
    echo 'got it';
} catch (Park\Problem) {
    echo 'too late';
}
