<?php /** @var array $brief @var array $projects */ ?>
<div class="page-head">
    <h1><?= e($brief['company_name']) ?></h1>
    <a class="btn btn-ghost" href="/app/briefs">All briefs</a>
</div>
<div class="panel-grid">
    <section class="panel">
        <h2>Brief details</h2>
        <dl class="detail-list">
            <dt>Tagline</dt><dd><?= e($brief['tagline'] ?: '—') ?></dd>
            <dt>Industry</dt><dd><?= e($brief['industry']) ?></dd>
            <dt>Mood</dt><dd><?php $moods = json_decode((string)$brief['mood'], true) ?: []; echo e(implode(', ', array_map('ucfirst', $moods)) ?: '—'); ?></dd>
            <dt>Mark preference</dt><dd><?= e(ucfirst($brief['symbol_style'])) ?></dd>
            <dt>Audience</dt><dd><?= e($brief['audience'] ?: '—') ?></dd>
            <dt>Status</dt><dd><span class="badge"><?= e($brief['status']) ?></span></dd>
            <dt>Created</dt><dd><?= e(htmldatetime($brief['created_at'])) ?></dd>
        </dl>
    </section>
    <section class="panel">
        <h2>Projects</h2>
        <?php if (!$projects): ?>
            <p class="empty-state">No projects for this brief yet.</p>
        <?php else: ?>
            <ul class="notice-list">
                <?php foreach ($projects as $p): ?>
                    <li>
                        <strong><?= e($p['name']) ?></strong>
                        <span class="badge"><?= e($p['status']) ?></span>
                        <a href="/app/concepts/<?= (int)$p['id'] ?>">Open gallery →</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
