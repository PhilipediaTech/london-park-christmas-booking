<?php
declare(strict_types=1);

namespace Park;

/** Signing in, signing up, and the one-click demo. */
final class Account
{
    public function __construct(private readonly Web $web)
    {
    }

    public function loginForm(): void
    {
        if ($this->web->user()) {
            $this->web->go('/bookings');
        }
        $this->web->page('login', ['title' => 'Sign in', 'email' => '', 'error' => '']);
    }

    public function login(): void
    {
        $email = strtolower($this->web->post('email'));
        try {
            $this->web->limit('login', 10, 10);
            $user = $this->web->db->one('SELECT * FROM users WHERE site_id = 1 AND email = ? AND is_active = 1', [$email]);
            // Check a password even when nobody was found, so both answers take as long.
            $hash = $user['password_hash'] ?? password_hash('nobody', PASSWORD_DEFAULT);
            if (!password_verify((string) ($_POST['password'] ?? ''), $hash) || !$user) {
                throw new Problem('That email and password do not match.');
            }
        } catch (Problem $problem) {
            http_response_code(422);
            $this->web->page('login', ['title' => 'Sign in', 'email' => $email, 'error' => $problem->getMessage()]);
        }
        $this->enter($user);
    }

    public function registerForm(): void
    {
        $this->web->page('register', ['title' => 'Create an account', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $old = ['name' => $this->web->post('name', 120), 'email' => strtolower($this->web->post('email', 160)), 'phone' => $this->web->post('phone', 30)];
        $password = (string) ($_POST['password'] ?? '');
        $errors = self::checkDetails($old);
        if (mb_strlen($password) < 10) {
            $errors['password'] = 'Use at least 10 characters.';
        }
        try {
            $this->web->limit('register', 10, 60);
            if (!$errors) {
                $id = $this->web->db->insert('users', $old + ['site_id' => 1, 'created_at' => now(),
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                $this->enter(['id' => $id, 'role' => 'customer', 'name' => $old['name']]);
            }
        } catch (Problem $problem) {
            $errors['name'] = $problem->getMessage();
        } catch (\PDOException $problem) {
            if (!Db::isDuplicate($problem)) {
                throw $problem;
            }
            $errors['email'] = 'There is already an account with this email.';
        }
        http_response_code(422);
        $this->web->page('register', ['title' => 'Create an account', 'old' => $old, 'errors' => $errors]);
    }

    private static function checkDetails(array $details): array
    {
        $errors = [];
        if (mb_strlen($details['name']) < 2) {
            $errors['name'] = 'Enter your name.';
        }
        if (!filter_var($details['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter an email address, like name@example.com.';
        }
        if ($details['phone'] !== '' && !preg_match('/^[0-9+() -]{7,}$/', $details['phone'])) {
            $errors['phone'] = 'Enter a phone number, or leave this empty.';
        }
        return $errors;
    }

    private function enter(array $user): never
    {
        $next = $this->web->takeNext($user['role'] === 'staff' ? '/staff' : '/');
        $this->web->signIn((int) $user['id']);
        $this->web->say('Welcome, ' . explode(' ', $user['name'])[0] . '.');
        $this->web->go($next);
    }

    public function logout(): void
    {
        $this->web->signOut();
        $this->web->say('You are signed out.', 'info');
        $this->web->go('/');
    }

    /** Opens the demo, or switches between the visitor's view and the staff's. */
    public function demo(): void
    {
        $as = $this->web->post('as') === 'staff' ? 'staff' : 'visitor';
        $demo = $_SESSION['demo'] ?? null;
        if (!$demo || !$this->web->db->value('SELECT id FROM sites WHERE id = ? AND expires_at > ?', [$demo['site'], now()])) {
            try {
                $this->web->limit('demo', 15, 60);
            } catch (Problem $problem) {
                $this->web->say($problem->getMessage(), 'bad');
                $this->web->go('/');
            }
            $demo = Demo::start($this->web->db);
        }
        unset($_SESSION['next']);
        $_SESSION['demo'] = $demo;
        $this->web->signIn($demo[$as]);
        $this->web->go($as === 'staff' ? '/staff' : '/');
    }

    public function details(): void
    {
        $user = $this->web->needUser();
        $this->web->page('account', ['title' => 'Your details', 'old' => $user, 'errors' => []]);
    }

    public function save(): void
    {
        $user = $this->web->needUser();
        $old = ['name' => $this->web->post('name', 120), 'email' => strtolower($this->web->post('email', 160)), 'phone' => $this->web->post('phone', 30)];
        $errors = self::checkDetails($old);
        $new = (string) ($_POST['new_password'] ?? '');
        if ($new !== '' && !$this->web->isDemo()) {
            if (!password_verify((string) ($_POST['password'] ?? ''), (string) $user['password_hash'])) {
                $errors['password'] = 'That is not your current password.';
            } elseif (mb_strlen($new) < 10) {
                $errors['new_password'] = 'Use at least 10 characters.';
            }
        }
        if (!$errors) {
            try {
                $this->web->db->run('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?', [...array_values($old), $user['id']]);
                if ($new !== '' && !$this->web->isDemo()) {
                    $this->web->db->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
                }
                $this->web->say('Saved.');
                $this->web->go('/account');
            } catch (\PDOException $problem) {
                if (!Db::isDuplicate($problem)) {
                    throw $problem;
                }
                $errors['email'] = 'Another account uses this email.';
            }
        }
        http_response_code(422);
        $this->web->page('account', ['title' => 'Your details', 'old' => $old, 'errors' => $errors]);
    }
}
