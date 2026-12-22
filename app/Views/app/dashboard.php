<?php /** @var array $stats @var array $remaining @var array $projects @var array $notifications */ ?>
<div class="page-head">
    <h1>Dashboard</h1>
    <a class="btn btn-primary" href="/app/briefs/new">New brand brief</a>
</div>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Briefs</span><strong><?= (int)$stats['briefs'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Projects</span><strong><?= (int)$stats['projects'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Concepts</span><strong><?= (int)$stats['concepts'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Exports</span><strong><?= (int)$stats['exports'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Generations left</span><strong><?= (int)$remaining['generation'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Exports left</span><strong><?= (int)$remaining['export'] ?></strong></div>
</div>

<div class="panel-grid">
    <section class="panel">
        <h2>Recent projects</h2>
        <?php if (!$projects): ?>
            <p class="empty-state">No projects yet. <a href="/app/briefs/new">Create your first brief</a>.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Name</th><th>Status</th><th>Concepts</th><th>Updated</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($projects as $p): ?>
                    <tr>
                        <td><?= e($p['name']) ?></td>
                        <td><span class="badge"><?= e($p['status']) ?></span></td>
                        <td><?= (int)$p['concept_count'] ?></td>
                        <td><?= e(htmldatetime($p['updated_at'])) ?></td>
                        <td><a href="/app/concepts/<?= (int)$p['id'] ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Notifications</h2>
        <?php if (!$notifications): ?>
            <p class="empty-state">You are all caught up.</p>
        <?php else: ?>
            <ul class="notice-list">
                <?php foreach ($notifications as $n): ?>
                    <li class="<?= $n['read_at'] ? 'is-read' : '' ?>">
                        <strong><?= e($n['title']) ?></strong>
                        <span><?= e($n['body']) ?></span>
                        <time><?= e(htmldatetime($n['created_at'])) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
