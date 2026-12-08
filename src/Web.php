<?php
declare(strict_types=1);

namespace Park;

/** The session, the signed-in person, and everything a page needs to answer. */
final class Web
{
    private ?array $user = null;
    private bool $looked = false;

    public function __construct(public readonly Db $db)
    {
        session_set_save_handler(new Sessions($db), true);
        session_name('park');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => self::isHttps(), 'path' => '/']);
        ini_set('session.use_strict_mode', '1');
        session_cache_limiter('');
        session_start();
    }

    public static function isHttps(): bool
    {
        return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS']);
    }

    /** Site 1 is the public one; a demo visitor is inside their own. */
    public function site(): int
    {
        $this->user();
        return (int) ($this->user['site_id'] ?? 1);
    }

    public function isDemo(): bool
    {
        return $this->site() !== 1;
    }

    public function user(): ?array
    {
        if (!$this->looked) {
            $this->looked = true;
            $id = $_SESSION['user'] ?? null;
            $this->user = $id ? $this->db->one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]) : null;
        }
        return $this->user;
    }

    public function isStaff(): bool
    {
        return ($this->user()['role'] ?? '') === 'staff';
    }

    public function signIn(int $userId): void
    {
        session_regenerate_id(true);
        $demo = $_SESSION['demo'] ?? null;
        $_SESSION = ['user' => $userId] + ($demo ? ['demo' => $demo] : []);
        $this->looked = false;
    }

    public function signOut(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->looked = false;
    }

    public function needUser(): array
    {
        if ($user = $this->user()) {
            return $user;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['next'] = $_SERVER['REQUEST_URI'];
        }
        $this->say('Please sign in first.', 'info');
        $this->go('/login');
    }

    public function needStaff(): array
    {
        $user = $this->needUser();
        if ($user['role'] !== 'staff') {
            $this->notFound();
        }
        return $user;
    }

    /** Where to go after signing in: only ever a page on this site. */
    public function takeNext(string $otherwise): string
    {
        $next = $_SESSION['next'] ?? '';
        unset($_SESSION['next']);
        return preg_match('~^/(?![/\\\\])~', $next) ? $next : $otherwise;
    }

    public function csrf(): string
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
    }

    public function checkCsrf(): void
    {
        if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
            $this->say('That page was open too long. Please try again.', 'bad');
            $back = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '/';
            $this->go(preg_match('~^/(?!/)~', $back) ? $back : '/');
        }
    }

    /** Slows down guessing: so many tries, then wait. */
    public function limit(string $what, int $tries, int $minutes): void
    {
        $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0]);
        $key = hash('sha256', "$what|$ip");
        $this->db->run(
            'INSERT INTO attempts (k, hits, resets_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE
             hits = IF(resets_at < ?, 1, hits + 1), resets_at = IF(resets_at < ?, VALUES(resets_at), resets_at)',
            [$key, date('Y-m-d H:i:s', time() + $minutes * 60), now(), now()],
        );
        if ($this->db->value('SELECT hits FROM attempts WHERE k = ?', [$key]) > $tries) {
            throw new Problem('Too many tries. Please wait a few minutes.');
        }
    }

    public function say(string $message, string $tone = 'good'): void
    {
        $_SESSION['flash'][] = [$tone, $message];
    }

    public function log(string $what): void
    {
        $this->db->insert('activity', ['site_id' => $this->site(), 'who' => $this->user()['name'] ?? 'Somebody',
            'what' => mb_substr($what, 0, 255), 'created_at' => now()]);
    }

    public function post(string $name, int $max = 200): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    public function get(string $name): string
    {
        $value = $_GET[$name] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    public function go(string $path): never
    {
        header("Location: $path", true, 303);
        session_write_close();
        exit;
    }

    public function notFound(): never
    {
        http_response_code(404);
        $this->page('missing', ['title' => 'Page not found']);
    }

    public function page(string $view, array $with = []): never
    {
        $web = $this;
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        extract($with, EXTR_SKIP);
        ob_start();
        require __DIR__ . "/../views/$view.php";
        $body = ob_get_clean();
        header('Cache-Control: private, no-store');
        require __DIR__ . '/../views/layout.php';
        session_write_close();
        exit;
    }
}
