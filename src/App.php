<?php
declare(strict_types=1);

namespace Park;

/** Matches an address to the code that answers it. */
final class App
{
    private const ROUTES = [
        'GET /' => [Visitor::class, 'home'],
        'GET /events/([\w-]+)' => [Visitor::class, 'event'],
        'GET /book/(\d+)' => [Visitor::class, 'seats'],
        'POST /book/(\d+)' => [Visitor::class, 'hold'],
        'GET /checkout/([\w-]+)' => [Visitor::class, 'checkout'],
        'POST /checkout/([\w-]+)' => [Visitor::class, 'pay'],
        'GET /bookings' => [Visitor::class, 'bookings'],
        'GET /bookings/([\w-]+)' => [Visitor::class, 'booking'],
        'GET /bookings/([\w-]+)/calendar' => [Visitor::class, 'calendar'],
        'POST /bookings/([\w-]+)/cancel' => [Visitor::class, 'cancel'],
        'GET /photo/([\w-]+)' => [Visitor::class, 'photo'],
        'GET /login' => [Account::class, 'loginForm'],
        'POST /login' => [Account::class, 'login'],
        'GET /register' => [Account::class, 'registerForm'],
        'POST /register' => [Account::class, 'register'],
        'POST /logout' => [Account::class, 'logout'],
        'POST /demo' => [Account::class, 'demo'],
        'GET /account' => [Account::class, 'details'],
        'POST /account' => [Account::class, 'save'],
        'GET /staff' => [Staff::class, 'dashboard'],
        'GET /staff/events' => [Staff::class, 'events'],
        'GET /staff/events/(new|\d+)' => [Staff::class, 'event'],
        'POST /staff/events/(new|\d+)' => [Staff::class, 'saveEvent'],
        'POST /staff/events/(\d+)/dates' => [Staff::class, 'addDate'],
        'POST /staff/dates/(\d+)/cancel' => [Staff::class, 'cancelDate'],
        'GET /staff/bookings' => [Staff::class, 'bookings'],
        'GET /staff/bookings\.csv' => [Staff::class, 'export'],
        'GET /staff/bookings/([\w-]+)' => [Staff::class, 'booking'],
        'POST /staff/bookings/([\w-]+)/cancel' => [Staff::class, 'cancelBooking'],
        'GET /staff/customers' => [Staff::class, 'customers'],
        'POST /staff/customers/(\d+)' => [Staff::class, 'toggleCustomer'],
        'GET /staff/gate' => [Staff::class, 'gate'],
        'POST /staff/gate' => [Staff::class, 'scan'],
    ];

    public static function run(string $databaseUrl): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

        $db = Db::connect($databaseUrl);
        $db->ensureSchema();
        Season::ensurePublic($db);
        $web = new Web($db);

        $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
        $path = rtrim(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'), '/') ?: '/';
        if ($method === 'POST') {
            $web->checkCsrf();
        }
        foreach (self::ROUTES as $route => [$class, $action]) {
            [$wanted, $pattern] = explode(' ', $route, 2);
            if ($wanted === $method && preg_match("~^$pattern$~", $path, $match)) {
                (new $class($web))->$action(...array_slice($match, 1));
                return;
            }
        }
        $web->notFound();
    }
}
