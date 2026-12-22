<?php
/** @var array $project @var array $concepts @var array $selected @var array $layers @var array $config @var array $palettes @var array $fonts @var array $lockups @var string $currentSvg */
$summary = json_decode((string)($selected['summary'] ?? '{}'), true);
$slots = is_array($summary) ? ($summary['slots'] ?? ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc']) : ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc'];
?>
<div class="page-head">
    <h1>Editor — <?= e($project['name']) ?></h1>
    <a class="btn btn-ghost" href="/app/concepts/<?= (int)$project['id'] ?>">Back to gallery</a>
</div>
<div class="editor-grid"
     data-project-id="<?= (int)$project['id'] ?>"
     data-concept-id="<?= (int)$selected['id'] ?>"
     data-csrf="<?= csrf_token() ?>">
    <section class="panel editor-preview-panel">
        <div class="preview-toolbar">
            <div class="segmented" role="group" aria-label="Preview background">
                <button type="button" class="seg-btn is-active" data-bg="light">Light</button>
                <button type="button" class="seg-btn" data-bg="dark">Dark</button>
            </div>
            <span id="editor-status" class="muted small" aria-live="polite"></span>
        </div>
        <div class="preview-stage" id="logo-preview" data-bg="light">
            <?= $currentSvg ?>
        </div>
        <div class="export-bar">
            <button class="btn btn-primary" id="export-svg" type="button">Download SVG</button>
            <button class="btn btn-ghost" id="export-png" type="button">Download transparent PNG</button>
            <a class="btn btn-ghost" href="/app/exports">Export history</a>
        </div>
        <p class="muted small">PNG renders client-side on a transparent canvas at 2× the viewBox; aspect ratio is preserved.</p>
    </section>

    <section class="panel editor-controls">
        <h2>Concept</h2>
        <div class="concept-switcher">
            <?php foreach ($concepts as $c): ?>
                <button type="button" class="chip concept-pick <?= $c['id'] == $selected['id'] ? 'is-active' : '' ?>"
                        data-id="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></button>
            <?php endforeach; ?>
        </div>
        <form id="editor-form" class="form-stack">
            <div class="form-row">
                <label for="name">Brand name</label>
                <input id="name" name="name" maxlength="28" value="<?= e($config['name'] ?? $project['company_name'] ?? '') ?>">
            </div>
            <div class="form-row">
                <label for="tagline">Tagline</label>
                <input id="tagline" name="tagline" maxlength="60" value="<?= e($config['tagline'] ?? $project['tagline'] ?? '') ?>">
            </div>
            <div class="form-grid-2">
                <div class="form-row">
                    <label for="font">Typeface</label>
                    <select id="font" name="font">
                        <?php foreach ($fonts as $key => $family): ?>
                            <option value="<?= e($key) ?>" <?= ($config['font'] ?? 'sans') === $key ? 'selected' : '' ?>><?= e(ucfirst($key)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="lockup">Lockup</label>
                    <select id="lockup" name="lockup">
                        <?php foreach ($lockups as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($config['lockup'] ?? 'horizontal') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <label class="check-label"><input type="checkbox" name="show_tagline" value="1" <?= !empty($config['show_tagline'] ?? true) ? 'checked' : '' ?>> Show tagline layer</label>
            </div>
            <fieldset>
                <legend>Palette slots</legend>
                <div class="palette-inputs">
                    <?php foreach (array_slice($slots, 0, 5) as $i => $hex): ?>
                        <label class="palette-input">
                            <input type="color" name="palette_colors[]" value="<?= e($config['palette_colors'][$i] ?? $hex) ?>">
                            <span>Slot <?= $i + 1 ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset>
                <legend>Layers</legend>
                <ul class="layer-list">
                    <?php foreach ($layers as $i => $layer): ?>
                        <?php $layerLabel = ($layer['name'] ?? $layer['kind'] ?? 'layer') . ' · ' . ($layer['kind'] ?? 'shape'); ?>
                        <li>
                            <label class="check-label">
                                <input type="checkbox" name="hidden_layers[]" value="<?= (int)$i ?>" <?= empty($layer['visible']) ? '' : 'checked' ?>>
                                <?= e($layerLabel) ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </fieldset>
            <button class="btn btn-primary btn-block" type="submit" id="editor-save">Apply changes</button>
        </form>
    </section>
</div>
<script src="/assets/js/editor.js" defer></script>
