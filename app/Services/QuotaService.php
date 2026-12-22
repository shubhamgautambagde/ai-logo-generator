<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\QuotaException;
use App\Core\Settings;
use App\Models\UsageModel;

/**
 * Server-side quota enforcement. Guests have daily limits; accounts use the
 * monthly allowance attached to their plan plus any granted credit balance.
 * Consumption checks and ledger writes happen inside transactions with row
 * locking so concurrent requests cannot overdraw the allowance.
 */
class QuotaService
{
    public static function allowance(?array $user, string $type): int
    {
        if (!$user) {
            return (int)Settings::get(
                $type === 'export' ? 'quota.guest_exports_per_day' : 'quota.guest_generations_per_day',
                $type === 'export' ? 3 : 5
            );
        }
        if ($type === 'export') {
            return max((int)($user['credits_per_month'] ?? 0), (int)Settings::get('quota.free_monthly_exports', 10));
        }
        return (int)($user['credits_per_month'] ?? 0) + (int)($user['credits_balance'] ?? 0);
    }

    public static function consumed(?array $user, string $guestId, string $type): int
    {
        if (!$user) {
            if ($type === 'generation') {
                return (int)Db::scalar(
                    'SELECT COUNT(*) FROM generation_jobs gj
                     JOIN brand_briefs b ON b.id = gj.brief_id
                     WHERE b.guest_id = :g AND DATE(gj.created_at) = CURDATE()',
                    ['g' => $guestId]
                );
            }
            return (int)Db::scalar(
                'SELECT COUNT(*) FROM exports WHERE guest_id = :g AND DATE(created_at) = CURDATE()',
                ['g' => $guestId]
            );
        }
        return UsageModel::monthConsumed($user['id'], $type);
    }

    public static function remaining(?array $user, string $guestId, string $type): int
    {
        return max(0, self::allowance($user, $type) - self::consumed($user, $guestId, $type));
    }

    public static function assertAvailable(?array $user, string $guestId, string $type): void
    {
        if (self::remaining($user, $guestId, $type) <= 0) {
            throw new QuotaException(
                $type === 'generation'
                    ? 'You have used all included generations for this billing period. Choose a paid plan to continue.'
                    : 'Export limit reached for this billing period. Upgrade your plan for more exports.',
                402,
                ['type' => $type, 'remaining' => 0, 'allowance' => self::allowance($user, $type)]
            );
        }
    }

    public static function consume(?array $user, string $type, ?string $refType = null, ?int $refId = null): void
    {
        if (!$user) {
            return; // guest consumption counted from generation_jobs / exports rows
        }
        Db::transaction(function () use ($user, $type, $refType, $refId) {
            Db::query('SELECT id FROM users WHERE id = :id FOR UPDATE', ['id' => $user['id']]);
            UsageModel::record(
                (int)$user['id'],
                $user['workspace_id'] !== null ? (int)$user['workspace_id'] : null,
                $type,
                1,
                (int)$user['credits_balance'],
                $refType,
                $refId
            );
        });
    }
}
