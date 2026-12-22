<?php
/** @var string $content @var string $pageTitle @var string $nav @var array $flash @var array|null $currentUser */
if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow');
}
$remainingGen = \App\Services\QuotaService::remaining($currentUser, \App\Core\Session::guestId(), 'generation');
$remainingExp = \App\Services\QuotaService::remaining($currentUser, \App\Core\Session::guestId(), 'export');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Studio</title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-shell">
<aside class="app-sidebar">
    <a class="brand brand-sm" href="/app/dashboard"><span aria-hidden="true">◆</span> Studio</a>
    <nav aria-label="Studio">
        <a href="/app/dashboard" <?= $nav === 'dashboard' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <a href="/app/briefs/new">New brief</a>
        <a href="/app/briefs" <?= $nav === 'briefs' ? 'aria-current="page"' : '' ?>>My briefs</a>
        <a href="/app/exports" <?= $nav === 'exports' ? 'aria-current="page"' : '' ?>>Exports</a>
        <a href="/app/billing/plans" <?= $nav === 'billing' ? 'aria-current="page"' : '' ?>>Plans & billing</a>
        <a href="/app/profile" <?= $nav === 'profile' ? 'aria-current="page"' : '' ?>>Profile</a>
        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
            <a href="/admin">Admin</a>
        <?php endif; ?>
    </nav>
    <div class="quota-box">
        <p><strong>Credits left</strong></p>
        <p>Generations: <?= (int)$remainingGen ?> · Exports: <?= (int)$remainingExp ?></p>
    </div>
</aside>
<div class="app-main">
    <header class="app-topbar">
        <div>
            <strong><?= e($currentUser['full_name'] ?? 'Guest') ?></strong>
            <?php if (!$currentUser): ?><span class="badge">guest session</span><?php endif; ?>
        </div>
        <?php if ($currentUser): ?>
            <form method="post" action="/auth/logout" class="inline-form">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
            </form>
        <?php else: ?>
            <a class="btn btn-primary btn-sm" href="/auth/register">Save my work</a>
        <?php endif; ?>
    </header>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <main class="container app-content">
        <?php echo $content; ?>
    </main>
</div>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
