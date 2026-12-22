<?php /** @var array $briefs */ ?>
<div class="page-head">
    <h1>Brand briefs</h1>
    <a class="btn btn-primary" href="/app/briefs/new">New brief</a>
</div>
<?php if (!$briefs): ?>
    <div class="panel empty-state">No briefs yet. Describe your brand to generate concepts.</div>
<?php else: ?>
    <div class="panel">
        <table class="data-table">
            <thead><tr><th>Company</th><th>Industry</th><th>Status</th><th>Projects</th><th>Created</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($briefs as $b): ?>
                <tr>
                    <td><?= e($b['company_name']) ?></td>
                    <td><?= e($b['industry']) ?></td>
                    <td><span class="badge"><?= e($b['status']) ?></span></td>
                    <td><?= (int)$b['project_count'] ?></td>
                    <td><?= e(htmldatetime($b['created_at'])) ?></td>
                    <td><a href="/app/briefs/<?= (int)$b['id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
