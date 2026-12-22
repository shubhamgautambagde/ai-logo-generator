<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\RateLimitException;

/**
 * Database-backed sliding-window throttling for authentication and public
 * endpoints. Cleanup of expired rows runs inside each hit and the cron job.
 */
class RateLimiter
{
    public static function hit(string $bucket, string $identity, int $max, int $windowSeconds): int
    {
        Db::query('DELETE FROM rate_limits WHERE expires_at < NOW()');
        $row = Db::one('SELECT id, hits FROM rate_limits WHERE bucket = :b AND identity = :i', ['b' => $bucket, 'i' => $identity]);
        $now = time();
        if (!$row) {
            Db::insert('rate_limits', [
                'bucket'       => $bucket,
                'identity'     => $identity,
                'hits'         => 1,
                'window_start' => date('Y-m-d H:i:s', $now),
                'expires_at'  => date('Y-m-d H:i:s', $now + $windowSeconds),
            ]);
            return 1;
        }
        $hits = (int)$row['hits'] + 1;
        Db::update('rate_limits', [
            'hits'       => $hits,
            'expires_at' => date('Y-m-d H:i:s', $now + $windowSeconds),
        ], 'id = :id', ['id' => $row['id']]);
        return $hits;
    }

    public static function check(string $bucket, string $identity, int $max, int $windowSeconds): void
    {
        $hits = self::hit($bucket, $identity, $max, $windowSeconds);
        if ($hits > $max) {
            throw new RateLimitException();
        }
    }

    public static function clear(string $bucket, string $identity): void
    {
        Db::delete('rate_limits', 'bucket = :b AND identity = :i', ['b' => $bucket, 'i' => $identity]);
    }
}
