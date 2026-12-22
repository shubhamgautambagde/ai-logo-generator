<?php /** @var \Throwable $exception */ ?>
<div class="error-box">
    <h1>403 — Access denied</h1>
    <p><?= e($exception->getMessage() ?: 'You do not have permission to view this resource.') ?></p>
    <p><a class="btn btn-primary" href="/app/dashboard">Go to dashboard</a> <a class="btn btn-ghost" href="/">Home</a></p>
</div>
