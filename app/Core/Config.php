<?php
declare(strict_types=1);

namespace App\Core;

class Config
{
    public static function get(string $key, $default = null)
    {
        $v = $GLOBALS['app_config'] ?? [];
        foreach (explode('.', $key) as $part) {
            if (is_array($v) && array_key_exists($part, $v)) {
                $v = $v[$part];
            } else {
                return $default;
            }
        }
        return $v;
    }

    public static function set(array $values): void
    {
        $GLOBALS['app_config'] = array_replace_recursive($GLOBALS['app_config'], $values);
    }

    public static function installed(): bool
    {
        return !empty($GLOBALS['app_config']['installed']);
    }

    public static function isProduction(): bool
    {
        return self::get('env') === 'production';
    }
}
