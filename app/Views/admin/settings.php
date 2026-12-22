<?php /** @var array $settings @var string $keyMasked @var bool $gatewayOn */ ?>
<h1>Settings</h1>
<form method="post" action="/admin/settings" class="form-grid-settings">
    <?= csrf_field() ?>
    <section class="panel">
        <h2>Site</h2>
        <div class="form-row"><label>Site name</label><input name="site_name" maxlength="80" value="<?= e($settings['site.name'] ?? '') ?>"></div>
        <div class="form-row"><label>Tagline</label><input name="site_tagline" maxlength="160" value="<?= e($settings['site.tagline'] ?? '') ?>"></div>
        <div class="form-row"><label>Brand color</label><input name="site_brand_color" type="color" value="<?= e($settings['site.brand_color'] ?? '#4f46e5') ?>"></div>
        <div class="form-row"><label>Support email</label><input name="site_support_email" type="email" value="<?= e($settings['site.support_email'] ?? '') ?>"></div>
    </section>
    <section class="panel">
        <h2>Guest quotas (daily)</h2>
        <div class="form-row"><label>Generations per day</label><input name="quota_guest_generations" type="number" min="0" value="<?= e($settings['quota.guest_generations'] ?? 5) ?>"></div>
        <div class="form-row"><label>Exports per day</label><input name="quota_guest_exports" type="number" min="0" value="<?= e($settings['quota.guest_exports'] ?? 3) ?>"></div>
        <label class="check-label"><input type="checkbox" name="maintenance_enabled" value="1" <?= !empty($settings['maintenance.enabled']) ? 'checked' : '' ?>> Maintenance mode (shown to future release wiring)</label>
    </section>
    <section class="panel">
        <h2>Image provider</h2>
        <div class="form-row">
            <label>Engine</label>
            <select name="provider_image_engine">
                <option value="local" <?= ($settings['provider.image_engine'] ?? 'local') === 'local' ? 'selected' : '' ?>>Local procedural SVG (active)</option>
                <option value="external" <?= ($settings['provider.image_engine'] ?? '') === 'external' ? 'selected' : '' ?>>External API (disabled until configured)</option>
            </select>
        </div>
        <div class="form-row"><label>API endpoint</label><input name="provider_endpoint" type="url" placeholder="https://provider.example/v1/images" value="<?= e($settings['provider.endpoint'] ?? '') ?>"></div>
        <div class="form-row"><label>API key <?= $keyMasked ? '(' . e($keyMasked) . ')' : '(stored server-side only)' ?></label><input name="provider_api_key" type="password" autocomplete="off" placeholder="Leave unchanged to keep current key"></div>
        <div class="form-row"><label>Model identifier</label><input name="provider_model" maxlength="80" value="<?= e($settings['provider.model'] ?? '') ?>"></div>
        <button class="btn btn-ghost" type="button" id="provider-test">Test connection</button>
        <p id="provider-test-result" class="muted small" aria-live="polite"></p>
    </section>
    <section class="panel">
        <h2>Mail</h2>
        <div class="form-row">
            <label>Driver</label>
            <select name="mail_driver">
                <option value="log" <?= ($settings['mail.driver'] ?? 'log') === 'log' ? 'selected' : '' ?>>Log file (no external delivery)</option>
                <option value="mail" <?= ($settings['mail.driver'] ?? '') === 'mail' ? 'selected' : '' ?>>PHP mail()</option>
            </select>
        </div>
        <div class="form-row"><label>From address</label><input name="mail_from" type="email" value="<?= e($settings['mail.from'] ?? '') ?>"></div>
        <p class="muted small">Payment gateway: <?= $gatewayOn ? 'configured' : 'disabled (pending transactions are recorded but never completed)' ?>.</p>
    </section>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>
<script>
document.getElementById('provider-test').addEventListener('click', async function () {
  const out = document.getElementById('provider-test-result');
  out.textContent = 'Testing…';
  try {
    const res = await fetch('/admin/settings/provider-test', {method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>', 'Accept': 'application/json'}});
    const data = await res.json();
    out.textContent = (data.data && data.data.message) || (data.error && data.error.message) || 'Unexpected response';
  } catch (e) { out.textContent = 'Request failed: ' + e; }
});
</script>
