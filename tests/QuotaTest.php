<?php
declare(strict_types=1);

use App\Services\QuotaService;

class QuotaTest
{
    public static function run(): array
    {
        $assertions = 0;

        // Guest allowances do not require a database connection.
        test_assert(QuotaService::allowance(null, 'generation') > 0, 'guest generation allowance positive', $assertions);
        test_assert(QuotaService::allowance(null, 'export') > 0, 'guest export allowance positive', $assertions);

        $user = ['credits_per_month' => 100, 'credits_balance' => 20];
        test_assert(QuotaService::allowance($user, 'generation') === 120, 'user allowance = plan credits + balance top-ups', $assertions);
        $userNoPlan = ['credits_per_month' => 0, 'credits_balance' => 0];
        test_assert(QuotaService::allowance($userNoPlan, 'export') >= 10, 'free-tier export floor applies', $assertions);

        return ['assertions' => $assertions];
    }
}
