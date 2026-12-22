<?php /** @var array $plans */ ?>
<h1>Plans &amp; entitlements</h1>
<p class="muted small">Prices use fixed DECIMAL storage with an ISO currency code. Quotas are enforced server-side on generation and export actions.</p>
<div class="plan-grid">
    <?php foreach ($plans as $plan): $features = json_decode((string)$plan['features'], true) ?: []; ?>
        <form method="post" action="/admin/plans/<?= (int)$plan['id'] ?>" class="panel plan-edit-form">
            <?= csrf_field() ?>
            <h2><?= e($plan['name']) ?> <span class="muted small">(<?= e($plan['slug']) ?>)</span></h2>
            <div class="form-grid-2">
                <div class="form-row"><label>Name</label><input name="name" required maxlength="80" value="<?= e($plan['name']) ?>"></div>
                <div class="form-row"><label>Price monthly</label><input name="price_monthly" required inputmode="decimal" value="<?= e($plan['price_monthly']) ?>"></div>
                <div class="form-row"><label>Currency</label><input name="currency" maxlength="3" value="<?= e($plan['currency']) ?>"></div>
                <div class="form-row"><label>Credits / month</label><input name="credits_per_month" type="number" min="0" value="<?= (int)$plan['credits_per_month'] ?>"></div>
            </div>
            <div class="form-row"><label>Features (comma separated)</label><input name="features" value="<?= e(implode(', ', $features)) ?>"></div>
            <div class="check-row">
                <label class="check-label"><input type="checkbox" name="export_svg" value="1" <?= $plan['export_svg'] ? 'checked' : '' ?>> SVG export</label>
                <label class="check-label"><input type="checkbox" name="export_png" value="1" <?= $plan['export_png'] ? 'checked' : '' ?>> PNG export</label>
                <label class="check-label"><input type="checkbox" name="export_zip" value="1" <?= $plan['export_zip'] ? 'checked' : '' ?>> Brand-kit ZIP</label>
                <label class="check-label"><input type="checkbox" name="is_active" value="1" <?= $plan['is_active'] ? 'checked' : '' ?>> Active</label>
            </div>
            <div class="form-row"><label>Sort order</label><input name="sort_order" type="number" value="<?= (int)$plan['sort_order'] ?>"></div>
            <button class="btn btn-primary" type="submit">Save plan</button>
        </form>
    <?php endforeach; ?>
</div>
