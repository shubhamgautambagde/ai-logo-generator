<?php
declare(strict_types=1);

namespace App\Core;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg = Config::get('session', []);
        $https = Security::isHttps();
        session_name((string)($cfg['name'] ?? 'ALOGSESSID'));
        session_set_cookie_params([
            'lifetime' => (int)($cfg['lifetime'] ?? 7200),
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool)($cfg['secure'] ?? $https),
            'httponly' => true,
            'samesite' => (string)($cfg['samesite'] ?? 'Lax'),
        ]);
        session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = random_token(32);
        }
        if (empty($_SESSION['guest_id'])) {
            $_SESSION['guest_id'] = random_token(16);
        }
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = random_token(32);
    }

    public static function csrf(): string
    {
        return (string)($_SESSION['csrf_token'] ?? '');
    }

    public static function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!is_string($token) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
            throw new CsrfException();
        }
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function guestId(): string
    {
        return (string)$_SESSION['guest_id'];
    }

    public static function flash(?string $type = null, $message = null)
    {
        if ($type === null) {
            $flash = $_SESSION['_flash'] ?? [];
            unset($_SESSION['_flash']);
            return $flash;
        }
        if ($message !== null) {
            $_SESSION['_flash'][$type] = $message;
            return null;
        }
        $value = $_SESSION['_flash'][$type] ?? null;
        unset($_SESSION['_flash'][$type]);
        return $value;
    }

    public static function keepOld(array $data): void
    {
        $_SESSION['_old'] = $data;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
