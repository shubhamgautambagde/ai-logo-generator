<?php /** @var array $project @var array $concepts */ ?>
<div class="page-head">
    <h1>Concept gallery</h1>
    <a class="btn btn-primary" href="/app/editor/<?= (int)$project['id'] ?>">Open editor</a>
</div>
<p class="muted">Six concepts generated for “<?= e($project['company_name']) ?>”. Select one to refine typography, colors and lockup.</p>
<div class="concept-grid">
    <?php foreach ($concepts as $c): ?>
        <article class="concept-card" data-concept="<?= (int)$c['id'] ?>">
            <div class="concept-preview"><?= $c['svg'] ?></div>
            <h3><?= e($c['title']) ?></h3>
            <p class="muted small"><?= e(ucfirst(str_replace('_', ' ', $c['style_key']))) ?> concept · seed #<?= (int)$c['seed'] ?></p>
            <div class="concept-actions">
                <form method="post" action="/api/concepts/<?= (int)$project['id'] ?>/<?= (int)$c['id'] ?>/select" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-primary" type="submit">Select as working concept</button>
                </form>
                <a class="btn btn-sm btn-ghost" href="/app/editor/<?= (int)$project['id'] ?>">Refine</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
