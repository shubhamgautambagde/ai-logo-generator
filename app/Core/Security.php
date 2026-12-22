<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Baseline security headers, output encoding helpers and small validation
 * primitives that do not belong to a specific service.
 */
class Security
{
    public static function sendBaselineHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        // No inline scripts/styles; all CSS/JS are static assets; SVG renders via markup whitelist.
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function noindex(): void
    {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }

    public static function isHttps(): bool
    {
        return (($_SERVER['HTTPS'] ?? '') === 'on')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function userAgent(): string
    {
        return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public static function hexColor(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            return strtolower($value);
        }
        return null;
    }

    public static function randomName(string $extension): string
    {
        return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
    }

    /** Prevent path traversal: ensure $path stays inside $baseDir. */
    public static function safePath(string $baseDir, string $name): string
    {
        $base = realpath($baseDir);
        if ($base === false) {
            throw new \RuntimeException('Storage directory missing: ' . $baseDir);
        }
        $candidate = $base . DIRECTORY_SEPARATOR . basename($name);
        if (strncmp(realpath($candidate) ?: $candidate, $base, strlen($base)) !== 0) {
            throw new PermissionException('Invalid file path.');
        }
        return $candidate;
    }
}
