<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class AuthTokenModel extends Model
{
    /** Password reset tokens store only a hash; the plain token goes to the user. */
    public static function createReset(int $userId, string $plainToken, int $ttlSeconds = 3600): int
    {
        Db::delete('password_reset_tokens', 'user_id = :u', ['u' => $userId]);
        return Db::insert('password_reset_tokens', [
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttlSeconds),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function findValidReset(string $plainToken): ?array
    {
        return Db::one(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $plainToken)]
        );
    }

    public static function consumeReset(int $id): void
    {
        Db::update('password_reset_tokens', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
    }

    public static function activeSessions(int $userId): array
    {
        return Db::all(
            'SELECT * FROM auth_sessions WHERE user_id = ? AND expires_at > NOW() ORDER BY last_active_at DESC',
            [$userId]
        );
    }

    public static function recordWebhook(string $provider, ?string $eventRef, string $payload, bool $signatureValid): int
    {
        return Db::insert('webhook_events', [
            'provider'        => $provider,
            'event_ref'       => $eventRef,
            'payload'         => $payload,
            'signature_valid' => $signatureValid ? 1 : 0,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }
}
