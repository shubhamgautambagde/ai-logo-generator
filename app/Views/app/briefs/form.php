<?php /** @var array $industries @var array $moods @var array $symbols @var array $palettes */ ?>
<div class="page-head"><h1>New brand brief</h1></div>
<form method="post" action="/app/briefs" class="form-card wizard" id="brief-form">
    <?= csrf_field() ?>
    <div class="form-row">
        <label for="company_name">Company or brand name <span aria-hidden="true">*</span></label>
        <input id="company_name" name="company_name" required maxlength="40" minlength="2" value="<?= old('company_name') ?>" placeholder="e.g. Nova Coffee">
    </div>
    <div class="form-row">
        <label for="tagline">Tagline <span class="muted">(optional)</span></label>
        <input id="tagline" name="tagline" maxlength="120" value="<?= old('tagline') ?>" placeholder="A short memorable line">
    </div>
    <div class="form-grid-2">
        <div class="form-row">
            <label for="industry">Industry <span aria-hidden="true">*</span></label>
            <select id="industry" name="industry" required>
                <option value="">Select…</option>
                <?php foreach ($industries as $ind): ?>
                    <option value="<?= e($ind) ?>" <?= old('industry') === $ind ? 'selected' : '' ?>><?= e(ucfirst($ind)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="symbol_style">Preferred mark</label>
            <select id="symbol_style" name="symbol_style">
                <?php foreach ($symbols as $s): ?>
                    <option value="<?= e($s) ?>" <?= old('symbol_style', 'auto') === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <fieldset class="chip-fieldset">
        <legend>Mood</legend>
        <div class="chip-row" data-chips>
            <?php foreach ($moods as $m): ?>
                <label class="chip"><input type="checkbox" name="mood[]" value="<?= e($m) ?>" <?= in_array($m, (array)old('mood', []), true) ? 'checked' : '' ?>><span><?= e(ucfirst($m)) ?></span></label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <div class="form-row">
        <label for="palette_id">Starting palette</label>
        <select id="palette_id" name="palette_id">
            <option value="">Surprise me (deterministic pick)</option>
            <?php foreach ($palettes as $p): $colors = json_decode((string)$p['colors'], true) ?: []; ?>
                <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> — <?= e(implode(' · ', array_slice($colors, 0, 3))) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <label for="audience">Target audience <span class="muted">(optional)</span></label>
        <input id="audience" name="audience" maxlength="160" value="<?= old('audience') ?>" placeholder="e.g. remote-first founders under 40">
    </div>
    <div class="form-actions">
        <button class="btn btn-primary btn-lg" type="submit">Generate six concepts</button>
        <p class="muted small">Generation consumes one credit from the current allowance. Guests receive a daily allowance.</p>
    </div>
</form>
