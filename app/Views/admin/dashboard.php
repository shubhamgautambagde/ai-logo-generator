<?php /** @var array $userStats @var array $exportStats @var array $jobStats @var array $totals @var array $recentAudit @var array $recentExports @var array $signupsWeek */ ?>
<h1>Overview</h1>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Users</span><strong><?= (int)$userStats['total'] ?></strong><span class="muted small"><?= (int)$userStats['new_week'] ?> new this week · <?= (int)$userStats['admins'] ?> admins</span></div>
    <div class="stat-card"><span class="stat-label">Projects</span><strong><?= (int)$totals['projects'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Concepts</span><strong><?= (int)$totals['concepts'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Exports</span><strong><?= (int)$exportStats['total'] ?></strong><span class="muted small"><?= (int)$exportStats['this_week'] ?> this week</span></div>
    <div class="stat-card"><span class="stat-label">Failed jobs</span><strong><?= (int)$jobStats['failed'] ?></strong><span class="muted small">queued <?= (int)$jobStats['queued'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Transactions</span><strong><?= (int)$totals['transactions'] ?></strong><span class="muted small">pending records only until gateway enabled</span></div>
</div>
<div class="panel-grid">
    <section class="panel">
        <h2>Recent audit entries</h2>
        <table class="data-table">
            <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th></tr></thead>
            <tbody>
            <?php foreach ($recentAudit as $a): ?>
                <tr>
                    <td><?= e(htmldatetime($a['created_at'])) ?></td>
                    <td><?= e($a['email'] ?? 'system') ?></td>
                    <td><?= e($a['action']) ?></td>
                    <td class="muted small"><?= e($a['entity_type']) ?>#<?= e($a['entity_id'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="panel">
        <h2>Recent exports</h2>
        <table class="data-table">
            <thead><tr><th>#</th><th>User</th><th>Format</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($recentExports as $ex): ?>
                <tr>
                    <td><?= (int)$ex['id'] ?></td>
                    <td><?= e($ex['email'] ?? 'guest') ?></td>
                    <td><?= e($ex['format']) ?></td>
                    <td><?= e(htmldatetime($ex['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <h2>Signups (7 days)</h2>
        <ul class="mini-bars">
            <?php foreach ($signupsWeek as $row): ?>
                <li><span><?= e($row['day']) ?></span><span class="bar" style="width:<?= max(8, (int)$row['c'] * 20) ?>%"></span><span><?= (int)$row['c'] ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
