<?php /** @var array $transactions @var array $events @var bool $gatewayOn */ ?>
<div class="page-head"><h1>Billing history</h1><a class="btn btn-ghost" href="/app/billing/plans">Back to plans</a></div>
<?php if (!$gatewayOn): ?>
    <p class="muted small">No live payment provider is connected; pending rows below are operational records, not charges.</p>
<?php endif; ?>
<section class="panel">
    <h2>Transactions</h2>
    <?php if (!$transactions): ?><p class="empty-state">No transactions yet.</p><?php else: ?>
        <table class="data-table">
            <thead><tr><th>Date</th><th>Provider</th><th>Amount</th><th>Status</th><th>Description</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?= e(htmldatetime($t['created_at'])) ?></td>
                    <td><?= e($t['provider']) ?></td>
                    <td><?= e($t['currency']) ?> <?= e(number_format((float)$t['amount'], 2)) ?></td>
                    <td><span class="badge"><?= e($t['status']) ?></span></td>
                    <td class="muted small"><?= e($t['description'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Usage events</h2>
    <?php if (!$events): ?><p class="empty-state">No usage events recorded yet.</p><?php else: ?>
        <table class="data-table">
            <thead><tr><th>Date</th><th>Event</th><th>Credits</th><th>Reference</th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td><?= e(htmldatetime($ev['created_at'])) ?></td>
                    <td><?= e($ev['event_type']) ?></td>
                    <td><?= (int)$ev['credits_delta'] > 0 ? '−' . (int)$ev['credits_delta'] : (int)$ev['credits_delta'] ?></td>
                    <td class="muted small"><?= e(($ev['ref_type'] ?? '') . ' #' . ($ev['ref_id'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
