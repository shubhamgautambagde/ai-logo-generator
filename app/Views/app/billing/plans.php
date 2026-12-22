<?php /** @var array $user @var array $plans @var bool $gatewayOn @var array $remaining @var array $usage */ ?>
<div class="page-head"><h1>Plans &amp; billing</h1></div>
<?php if (!$gatewayOn): ?>
    <div class="flash flash-error">
        Online checkout is <strong>not configured</strong> on this instance. Selecting a plan records a pending request only; no payment is taken and the plan does not change until an administrator connects an authorized payment gateway.
    </div>
<?php endif; ?>
<div class="panel">
    <h2>Current allowance</h2>
    <p>Plan: <strong><?= e($user['plan_name'] ?? 'Free') ?></strong></p>
    <div class="meter-row"><span>Generations</span><div class="meter"><i style="width:<?= min(100, (int)$usage['generation'] > 0 ? 100 - (int)$remaining['generation'] : 0) ?>%"></i></div><span><?= (int)$usage['generation'] ?> used · <?= (int)$remaining['generation'] ?> left</span></div>
    <div class="meter-row"><span>Exports</span><div class="meter"><i style="width:<?= min(100, (int)$usage['export'] > 0 ? 100 - (int)$remaining['export'] : 0) ?>%"></i></div><span><?= (int)$usage['export'] ?> used · <?= (int)$remaining['export'] ?> left</span></div>
</div>
<div class="plan-grid">
    <?php foreach ($plans as $plan): $features = json_decode((string)$plan['features'], true) ?: []; ?>
        <article class="plan-card <?= ($user['plan_slug'] ?? '') === $plan['slug'] ? 'plan-current' : '' ?>">
            <h3><?= e($plan['name']) ?></h3>
            <p class="price"><?= e($plan['currency']) ?> <?= e(number_format((float)$plan['price_monthly'], 2)) ?><span>/month</span></p>
            <ul>
                <li><?= (int)$plan['credits_per_month'] ?> generation credits / month</li>
                <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
            </ul>
            <?php if (($user['plan_slug'] ?? '') === $plan['slug']): ?>
                <span class="badge">Current plan</span>
            <?php else: ?>
                <form method="post" action="/app/billing/checkout" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="plan" value="<?= e($plan['slug']) ?>">
                    <button class="btn btn-ghost" type="submit" <?= !$gatewayOn ? 'title="No live payment provider configured"' : '' ?>>
                        <?= $gatewayOn ? 'Upgrade' : 'Request upgrade (offline)' ?>
                    </button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<p class="muted small"><a href="/app/billing/history">View billing history and usage events →</a></p>
