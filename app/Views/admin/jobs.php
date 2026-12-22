<?php /** @var array $queue @var array $generation @var array $stats */ ?>
<h1>Jobs queue</h1>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Queued</span><strong><?= (int)$stats['queued'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Running</span><strong><?= (int)$stats['running'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Succeeded</span><strong><?= (int)$stats['succeeded'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Failed</span><strong><?= (int)$stats['failed'] ?></strong></div>
</div>
<section class="panel">
    <h2>Generation jobs</h2>
    <table class="data-table">
        <thead><tr><th>#</th><th>Brief</th><th>Engine</th><th>Status</th><th>Results</th><th>Attempts</th><th>Last error</th><th>Created</th></tr></thead>
        <tbody>
        <?php foreach ($generation as $j): ?>
            <tr>
                <td><?= (int)$j['id'] ?></td>
                <td>#<?= (int)$j['brief_id'] ?></td>
                <td><?= e($j['engine']) ?></td>
                <td><span class="badge <?= $j['status'] === 'failed' ? 'badge-warn' : '' ?>"><?= e($j['status']) ?></span></td>
                <td><?= (int)$j['result_count'] ?></td>
                <td><?= (int)$j['attempts'] ?></td>
                <td class="muted small"><?= e($j['last_error'] ?? '') ?></td>
                <td><?= e(htmldatetime($j['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<section class="panel">
    <h2>Generic queue</h2>
    <table class="data-table">
        <thead><tr><th>#</th><th>Type</th><th>Status</th><th>Attempts</th><th>Last error</th><th>Created</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($queue as $job): ?>
            <tr>
                <td><?= (int)$job['id'] ?></td>
                <td><?= e($job['job_type']) ?></td>
                <td><span class="badge"><?= e($job['status']) ?></span></td>
                <td><?= (int)$job['attempts'] ?></td>
                <td class="muted small"><?= e($job['last_error'] ?? '') ?></td>
                <td><?= e(htmldatetime($job['created_at'])) ?></td>
                <td>
                    <?php if (in_array($job['status'], ['failed', 'pending'], true)): ?>
                        <form method="post" action="/admin/jobs/<?= (int)$job['id'] ?>/retry" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-ghost" type="submit">Retry</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
