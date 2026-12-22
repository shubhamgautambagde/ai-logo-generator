<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\RateLimiter;

class Auth
{
    public static function id(): ?int
    {
        $id = Session::get('uid');
        return $id !== null ? (int)$id : null;
    }

    public static function check(): bool
    {
        return self::id() !== null && self::user() !== null;
    }

    public static function user(): ?array
    {
        $id = self::id();
        if ($id === null) {
            return null;
        }
        return Db::one(
            'SELECT u.*, p.slug AS plan_slug, p.name AS plan_name, p.credits_per_month
             FROM users u LEFT JOIN plans p ON p.id = u.plan_id
             WHERE u.id = ? AND u.status <> "deleted"',
            [$id]
        );
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    public static function attempt(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $identity = $email . '|' . Security::clientIp();
        $max = (int)Config::get('security.login_max_attempts', 5);
        $window = (int)Config::get('security.login_window_seconds', 300);
        RateLimiter::check('login', $identity, $max, $window);

        $user = Db::one('SELECT * FROM users WHERE email = ? AND status <> "deleted"', [$email]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            RateLimiter::hit('login', $identity, $max, $window);
            throw new PermissionException('These credentials do not match our records.');
        }
        if ($user['status'] === 'locked') {
            throw new PermissionException('This account is locked. Contact the administrator.');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $user['id']]);
        }
        self::login($user);
        RateLimiter::clear('login', $identity);
        Audit::log('auth.login', 'user', (int)$user['id']);
        return $user;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('uid', (int)$user['id']);
        Db::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);
        Db::insert('auth_sessions', [
            'user_id'        => (int)$user['id'],
            'session_hash'   => hash('sha256', (string)session_id()),
            'ip'             => Security::clientIp(),
            'user_agent'     => Security::userAgent(),
            'last_active_at' => date('Y-m-d H:i:s'),
            'created_at'     => date('Y-m-d H:i:s'),
            'expires_at'     => date('Y-m-d H:i:s', time() + (int)Config::get('session.lifetime', 7200)),
        ]);
    }

    public static function logout(): void
    {
        $hash = hash('sha256', (string)session_id());
        Db::delete('auth_sessions', 'session_hash = :h', ['h' => $hash]);
        Audit::log('auth.logout', 'user', self::id());
        Session::destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            throw new LoginRequiredException('/auth/login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            throw new PermissionException('Administrator access required.');
        }
    }
}
