<?php /** @var array $users @var array $filters @var int $total @var int $page @var int $pages @var array $plans */ ?>
<h1>Users</h1>
<form method="get" action="/admin/users" class="filter-bar">
    <input type="search" name="q" placeholder="Search name or email" value="<?= e($filters['q']) ?>">
    <select name="role">
        <option value="">Any role</option>
        <option value="user" <?= $filters['role'] === 'user' ? 'selected' : '' ?>>User</option>
        <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
    <select name="status">
        <option value="">Any status</option>
        <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="locked" <?= $filters['status'] === 'locked' ? 'selected' : '' ?>>Locked</option>
    </select>
    <button class="btn btn-sm btn-ghost" type="submit">Filter</button>
    <span class="muted small"><?= (int)$total ?> result(s)</span>
</form>
<div class="panel">
    <table class="data-table">
        <thead><tr><th>ID</th><th>Name / email</th><th>Role</th><th>Status</th><th>Plan</th><th>Last login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><strong><?= e($u['full_name']) ?></strong><br><span class="muted small"><?= e($u['email']) ?></span></td>
                <td>
                    <form method="post" action="/admin/users/<?= (int)$u['id'] ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <select name="role" aria-label="Role">
                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>user</option>
                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                        </select>
                        <select name="status" aria-label="Status">
                            <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>active</option>
                            <option value="locked" <?= $u['status'] === 'locked' ? 'selected' : '' ?>>locked</option>
                        </select>
                        <select name="plan_id" aria-label="Plan">
                            <option value="">—</option>
                            <?php foreach ($plans as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= (int)$u['plan_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['slug']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-ghost" type="submit">Save</button>
                    </form>
                </td>
                <td><span class="badge"><?= e($u['status']) ?></span></td>
                <td class="muted small"><?= e($u['plan_id'] ?? '') ?></td>
                <td><?= e(htmldatetime($u['last_login_at'])) ?></td>
                <td class="muted small"><?= e(htmldatetime($u['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="pager">Page <?= (int)$page ?> of <?= (int)$pages ?></p>
</div>
