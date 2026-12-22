<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Persisted key/value settings (DB table `settings`) with config-file
 * fallbacks. Secrets such as provider keys are stored here, never rendered
 * back in full and never sent to the browser.
 */
class Settings
{
    private static ?array $cache = null;

    public const DEFAULTS = [
        'site.name'              => 'AI Logo Generator',
        'site.tagline'           => 'Original SVG logo concepts for founders, agencies and creators.',
        'site.brand_color'       => '#4f46e5',
        'site.currency'          => 'INR',
        'site.support_email'     => 'support@example.test',
        'quota.guest_generations' => 5,
        'quota.guest_exports'     => 3,
        'provider.image_engine'   => 'local',
        'provider.endpoint'       => '',
        'provider.api_key'         => '',
        'provider.model'          => '',
        'mail.driver'             => 'log',
        'mail.from'               => 'no-reply@logo.example.test',
        'maintenance.enabled'     => '0',
    ];

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $values = self::DEFAULTS;
        if (Config::installed()) {
            try {
                foreach (Db::all('SELECT skey, svalue FROM settings') as $row) {
                    $values[$row['skey']] = $row['svalue'];
                }
            } catch (\Throwable $e) {
                // Before migrations, keep defaults.
            }
        }
        return self::$cache = $values;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        $exists = Db::one('SELECT id FROM settings WHERE skey = ?', [$key]);
        if ($exists) {
            Db::update('settings', ['svalue' => $value, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $exists['id']]);
        } else {
            Db::insert('settings', ['skey' => $key, 'svalue' => $value, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        self::$cache = null;
    }
}
