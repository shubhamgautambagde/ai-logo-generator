<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class UsageModel extends Model
{
    protected static ?string $table = 'usage_events';

    public static function record(?int $userId, ?int $workspaceId, string $type, int $delta, ?int $balanceAfter, ?string $refType = null, ?int $refId = null): void
    {
        Db::insert('usage_events', [
            'user_id'        => $userId,
            'workspace_id'  => $workspaceId,
            'event_type'    => $type,
            'credits_delta' => $delta,
            'balance_after' => $balanceAfter,
            'ref_type'       => $refType,
            'ref_id'         => $refId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /** Credits consumed in the current calendar month by event type. */
    public static function monthConsumed(?int $userId, string $type): int
    {
        $sql = 'SELECT COALESCE(SUM(ABS(credits_delta)),0) FROM usage_events
                WHERE event_type = :type AND created_at >= DATE_FORMAT(NOW(), "%Y-%m-01")';
        $params = ['type' => $type];
        if ($userId !== null) {
            $sql .= ' AND user_id = :uid';
            $params['uid'] = $userId;
        }
        return (int)Db::scalar($sql, $params);
    }

    public static function listFor(?int $userId, int $limit = 30): array
    {
        return Db::all(
            'SELECT * FROM usage_events WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    public static function transactionsFor(?int $userId, int $limit = 30): array
    {
        return Db::all(
            'SELECT * FROM payment_transactions WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit,
            [$userId]
        );
    }
}
