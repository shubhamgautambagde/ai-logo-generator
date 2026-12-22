<?php
declare(strict_types=1);

/**
 * Cron: retention and hygiene. Run daily:
 *   30 3 * * * /usr/bin/php8.3 /path/to/scripts/cron/cleanup.php >> /path/to/storage/logs/cron.log 2>&1
 */
require __DIR__ . '/../../app/bootstrap.php';

use App\Core\Db;

$log = static function (string $message): void {
    @file_put_contents(APP_ROOT . '/storage/logs/cron.log', date('Y-m-d H:i:s') . ' [cleanup] ' . $message . PHP_EOL, FILE_APPEND);
};

$deleted = [
    'reset_tokens'  => Db::delete('password_reset_tokens', 'expires_at < NOW() OR used_at IS NOT NULL AND used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)'),
    'auth_sessions' => Db::delete('auth_sessions', 'expires_at < NOW()'),
    'rate_limits'   => Db::delete('rate_limits', 'expires_at < NOW()'),
];

// Anonymize soft-deleted accounts older than 30 days.
$deletedUsers = Db::query(
    'UPDATE users SET email = CONCAT("deleted-", id, "@anonymized.invalid"), full_name = "Deleted user", password_hash = "", updated_at = NOW()
     WHERE status = "deleted" AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY) AND email NOT LIKE "deleted-%"'
)->rowCount();
$deleted['anonymized_users'] = $deletedUsers;

// Rotate large error log.
$errorLog = APP_ROOT . '/storage/logs/error.log';
if (is_file($errorLog) && filesize($errorLog) > 1_048_576) {
    @rename($errorLog, APP_ROOT . '/storage/logs/error.log.1');
    $log('error.log rotated');
}

$log('cleanup: ' . json_encode($deleted));
echo "cleanup done\n";
