<?php /** @var \Throwable $exception @var int $status */ ?>
<div class="error-box">
    <h1><?= (int)$status ?> — Something went wrong</h1>
    <?php if (\App\Core\Config::get('debug')): ?>
        <p class="muted"><?= e(get_class($exception)) ?>: <?= e($exception->getMessage()) ?></p>
        <pre class="trace"><?= e($exception->getFile()) ?>:<?= (int)$exception->getLine() ?></pre>
    <?php else: ?>
        <p>An unexpected error occurred. Please try again or contact support. Details were written to the application log.</p>
    <?php endif; ?>
    <p><a class="btn btn-primary" href="/">Back to home</a></p>
</div>
