<?php /** @var array $messages */ ?>
<h1>Contact inbox</h1>
<div class="panel">
    <?php if (!$messages): ?><p class="empty-state">No messages yet.</p><?php else: ?>
        <table class="data-table">
            <thead><tr><th>Date</th><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($messages as $m): ?>
                <tr>
                    <td><?= e(htmldatetime($m['created_at'])) ?></td>
                    <td><?= e($m['name']) ?></td>
                    <td><?= e($m['email']) ?></td>
                    <td><?= e($m['subject']) ?></td>
                    <td class="muted small"><?= e(mb_substr($m['body'], 0, 160)) ?></td>
                    <td><span class="badge"><?= e($m['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
