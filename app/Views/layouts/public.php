<?php
/** @var string $content @var string $pageTitle @var string $nav @var array $flash @var array|null $currentUser */
$brand = \App\Core\Settings::get('site.name', 'AI Logo Generator');
$brandColor = \App\Core\Settings::get('site.brand_color', '#4f46e5');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e($brand) ?></title>
    <meta name="description" content="<?= e(\App\Core\Settings::get('site.tagline', 'Original SVG logo concepts for founders, agencies and creators.')) ?>">
    <link rel="canonical" href="<?= e(\App\Core\Config::get('app.url', '')) . e($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e(\App\Core\Settings::get('site.tagline', '')) ?>">
    <meta property="og:type" content="website">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="/" style="--brand:<?= e($brandColor) ?>">
            <span class="brand-mark" aria-hidden="true">◆</span> <?= e($brand) ?>
        </a>
        <nav class="main-nav" aria-label="Primary">
            <a href="/features" <?= $nav === 'features' ? 'aria-current="page"' : '' ?>>Features</a>
            <a href="/pricing" <?= $nav === 'pricing' ? 'aria-current="page"' : '' ?>>Pricing</a>
            <a href="/faq" <?= $nav === 'faq' ? 'aria-current="page"' : '' ?>>FAQ</a>
            <a href="/contact" <?= $nav === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a>
        </nav>
        <div class="header-actions">
            <?php if ($currentUser): ?>
                <a class="btn btn-ghost" href="/app/dashboard">Dashboard</a>
                <form method="post" action="/auth/logout" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost" href="/auth/login">Sign in</a>
                <a class="btn btn-primary" href="/app/briefs/new">Start free</a>
            <?php endif; ?>
        </div>
        <button class="nav-toggle" data-nav-toggle aria-label="Toggle menu" aria-expanded="false">☰</button>
    </div>
</header>
<?php require __DIR__ . '/../partials/flash.php'; ?>
<main>
    <?php echo $content; ?>
</main>
<footer class="site-footer">
    <div class="container footer-row">
        <p>© <?= date('Y') ?> <?= e($brand) ?> · Fictional demo data; adapt legal pages before launch.</p>
        <nav aria-label="Legal">
            <a href="/privacy">Privacy</a>
            <a href="/terms">Terms</a>
            <a href="/contact">Contact</a>
        </nav>
    </div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
