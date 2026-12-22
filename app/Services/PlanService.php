<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\Settings;
use App\Models\PlanModel;

/**
 * Plan catalogue and (disabled) checkout. No payment provider is active by
 * default; beginPendingCheckout only records a pending transaction and an
 * admin-visible message. It never marks anything completed.
 */
class PlanService
{
    public static function gatewayConfigured(): bool
    {
        return (string)Settings::get('provider.payment_gateway', 'none') !== 'none';
    }

    public static function displayPlans(): array
    {
        return PlanModel::active();
    }

    public static function beginPendingCheckout(array $user, array $plan): int
    {
        return Db::insert('payment_transactions', [
            'user_id'     => (int)$user['id'],
            'provider'    => 'none',
            'provider_ref' => null,
            'amount'     => (float)$plan['price_monthly'],
            'currency'    => $plan['currency'] ?? 'INR',
            'status'      => 'pending',
            'description' => 'Pending upgrade to ' . $plan['name'] . ' (no live gateway configured)',
            'payload'     => json_encode(['reason' => 'gateway_disabled', 'plan_slug' => $plan['slug']]),
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
