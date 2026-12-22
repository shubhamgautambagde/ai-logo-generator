<?php
declare(strict_types=1);

/** Global small helpers used by controllers and views. */

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key, $default = null)
{
    return App\Core\Config::get($key, $default);
}

function csrf_token(): string
{
    return App\Core\Session::csrf();
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(App\Core\Session::csrf()) . '">';
}

function old(string $key, $default = null)
{
    $old = App\Core\Session::get('_old');
    $value = $old[$key] ?? $default;
    if (is_array($value)) {
        return $value;
    }
    return e((string)$value);
}

function flash(string $type, ?string $message = null)
{
    return App\Core\Session::flash($type, $message);
}

function htmldatetime(?string $utc): string
{
    if (!$utc) {
        return '';
    }
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'UTC');
    try {
        return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone($tz)->format('M j, Y H:i');
    } catch (\Throwable $e) {
        return $utc;
    }
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function json_safe($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
