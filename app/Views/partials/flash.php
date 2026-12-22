<?php /** @var array $flash */ ?>
<?php if (!empty($flash['ok']) || !empty($flash['error']) || !empty($flash['errors'])): ?>
    <div class="flash-stack container" aria-live="polite">
        <?php if (!empty($flash['ok'])): ?>
            <div class="flash flash-ok"><?= e($flash['ok']) ?></div>
        <?php endif; ?>
        <?php if (!empty($flash['error'])): ?>
            <div class="flash flash-error"><?= e($flash['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($flash['errors']) && is_array($flash['errors'])): ?>
            <div class="flash flash-error">
                <ul>
                    <?php foreach ($flash['errors'] as $messages): foreach ((array)$messages as $msg): ?>
                        <li><?= e($msg) ?></li>
                    <?php endforeach; endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
