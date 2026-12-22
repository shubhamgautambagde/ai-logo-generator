<?php /** @var array $exports */ ?>
<h1>Export moderation</h1>
<p class="muted small">Deleting a record also removes its private file. Destructive actions are written to the audit log.</p>
<div class="panel">
    <table class="data-table">
        <thead><tr><th>#</th><th>Owner</th><th>Format</th><th>Size</th><th>Checksum</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($exports as $ex): ?>
            <tr>
                <td><?= (int)$ex['id'] ?></td>
                <td><?= e($ex['email'] ?? 'guest') ?></td>
                <td><span class="badge"><?= e($ex['format']) ?></span></td>
                <td><?= number_format((int)$ex['file_size']) ?> B</td>
                <td class="mono small muted"><?= e(mb_substr((string)$ex['sha256'], 0, 12)) ?>…</td>
                <td><?= e(htmldatetime($ex['created_at'])) ?></td>
                <td>
                    <form method="post" action="/admin/exports/<?= (int)$ex['id'] ?>/delete" class="inline-form" data-confirm="Delete export #<?= (int)$ex['id'] ?> and its file?">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
