<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Request;
use App\Models\PlanModel;
use App\Models\UsageModel;
use App\Services\PlanService;
use App\Services\QuotaService;

class BillingController extends Controller
{
    public function plans(Request $req)
    {
        $user = Auth::user();
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        return $this->view('app/billing/plans', [
            'title'      => 'Plans & billing',
            'nav'        => 'billing',
            'user'       => $user,
            'plans'      => PlanService::displayPlans(),
            'gatewayOn'  => PlanService::gatewayConfigured(),
            'remaining'  => [
                'generation' => QuotaService::remaining($user, $gid, 'generation'),
                'export'     => QuotaService::remaining($user, $gid, 'export'),
            ],
            'usage' => [
                'generation' => QuotaService::consumed($user, $gid, 'generation'),
                'export'     => QuotaService::consumed($user, $gid, 'export'),
            ],
        ], 'app');
    }

    public function checkout(Request $req)
    {
        $user = Auth::user();
        $slug = (string)$req->input('plan', '');
        $plan = PlanModel::bySlug($slug);
        if (!$plan || !$plan['is_active']) {
            $this->flashError('That plan is not available.');
            return $this->redirect('/app/billing/plans');
        }
        if (!PlanService::gatewayConfigured()) {
            $txId = PlanService::beginPendingCheckout($user, $plan);
            Audit::log('billing.checkout_pending', 'payment_transaction', $txId, ['plan' => $plan['slug']]);
            $this->flashError('Online checkout is not configured on this instance. A pending request #' . $txId . ' was recorded; no payment was taken. An administrator must connect a payment provider before upgrades can complete.');
            return $this->redirect('/app/billing/history');
        }
        // Future: redirect to hosted checkout after provider configuration.
        $this->flashOk('Checkout provider connected (sandbox).');
        return $this->redirect('/app/billing/history');
    }

    public function history(Request $req)
    {
        $user = Auth::user();
        return $this->view('app/billing/history', [
            'title'         => 'Billing history',
            'nav'           => 'billing',
            'user'          => $user,
            'transactions'  => UsageModel::transactionsFor((int)$user['id'], 30),
            'events'        => UsageModel::listFor((int)$user['id'], 30),
            'gatewayOn'     => PlanService::gatewayConfigured(),
        ], 'app');
    }

    /**
     * Payment provider webhook. No live provider by default: the endpoint still
     * records the event, verifies the signature shape when a secret exists, and
     * never changes a subscription without a verified, replayed-checked event.
     */
    public function webhook(Request $req)
    {
        $payload = (string)file_get_contents('php://input');
        $signature = (string)($req->headers['x-signature'] ?? '');
        $secret = (string)\App\Core\Settings::get('provider.webhook_secret', '');
        $valid = $secret !== '' && hash_equals($secret, $signature);
        \App\Models\AuthTokenModel::recordWebhook('payments', $req->headers['x-event-id'] ?? null, $payload, $valid);
        return $this->json(['data' => ['received' => true, 'processed' => false, 'reason' => $valid ? 'queued' : 'gateway_disabled_or_bad_signature']], 200);
    }
}
