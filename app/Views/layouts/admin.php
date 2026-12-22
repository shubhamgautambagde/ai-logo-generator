<?php
/** @var string $content @var string $pageTitle @var string $nav @var array $flash @var array|null $currentUser */
if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Admin</title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="admin-shell">
<aside class="app-sidebar admin-sidebar">
    <a class="brand brand-sm" href="/admin"><span aria-hidden="true">◆</span> Admin</a>
    <nav aria-label="Admin">
        <a href="/admin" <?= $nav === 'dashboard' ? 'aria-current="page"' : '' ?>>Overview</a>
        <a href="/admin/users" <?= $nav === 'users' ? 'aria-current="page"' : '' ?>>Users</a>
        <a href="/admin/plans" <?= $nav === 'plans' ? 'aria-current="page"' : '' ?>>Plans</a>
        <a href="/admin/settings" <?= $nav === 'settings' ? 'aria-current="page"' : '' ?>>Settings</a>
        <a href="/admin/jobs" <?= $nav === 'jobs' ? 'aria-current="page"' : '' ?>>Jobs</a>
        <a href="/admin/audit" <?= $nav === 'audit' ? 'aria-current="page"' : '' ?>>Audit log</a>
        <a href="/admin/exports" <?= $nav === 'exports' ? 'aria-current="page"' : '' ?>>Exports</a>
        <a href="/admin/messages" <?= $nav === 'messages' ? 'aria-current="page"' : '' ?>>Messages</a>
        <a href="/app/dashboard">Back to studio</a>
    </nav>
</aside>
<div class="app-main">
    <header class="app-topbar">
        <strong>Administration</strong>
        <form method="post" action="/auth/logout" class="inline-form">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
        </form>
    </header>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <main class="container app-content">
        <?php echo $content; ?>
    </main>
</div>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
