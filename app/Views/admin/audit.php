<?php /** @var array $entries @var array $filters @var int $total */ ?>
<h1>Audit log</h1>
<form method="get" action="/admin/audit" class="filter-bar">
    <input name="action" placeholder="Action contains…" value="<?= e($filters['action']) ?>">
    <select name="entity_type">
        <option value="">Any entity</option>
        <?php foreach (['user', 'project', 'concept', 'export', 'plan', 'setting', 'job_queue', 'payment_transaction', 'contact_message'] as $et): ?>
            <option value="<?= $et ?>" <?= $filters['entity_type'] === $et ? 'selected' : '' ?>><?= e($et) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-ghost" type="submit">Filter</button>
    <span class="muted small"><?= (int)$total ?> entries</span>
</form>
<div class="panel">
    <table class="data-table">
        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $a): ?>
            <tr>
                <td><?= e(htmldatetime($a['created_at'])) ?></td>
                <td><?= e(($a['full_name'] ?: ($a['email'] ?? 'system'))) ?></td>
                <td><?= e($a['action']) ?></td>
                <td class="muted small"><?= e($a['entity_type']) ?> #<?= e($a['entity_id'] ?? '') ?></td>
                <td class="muted small"><?= e($a['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
