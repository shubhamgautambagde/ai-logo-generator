<?php /** @var array $plans @var array $palettes */ ?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <h1>Brand concepts that feel like yours — generated as editable SVG logos</h1>
            <p class="lead">Describe your industry and mood, review six original concepts, refine typography and colors in the editor, then export safe SVG and transparent PNG assets with a provenance record.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="/app/briefs/new">Create a free concept</a>
                <a class="btn btn-ghost btn-lg" href="/features">See how it works</a>
            </div>
            <p class="muted small">No account required to try; sign up to save history and unlock plan allowances.</p>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="preview-card">
                <svg viewBox="0 0 512 512" width="220" height="220" role="img" aria-label="Sample abstract mark">
                    <circle cx="190" cy="200" r="90" fill="#4f46e5" opacity="0.92"/>
                    <circle cx="310" cy="240" r="64" fill="#7c3aed" opacity="0.85"/>
                    <path d="M 150 330 Q 256 250 360 330" fill="none" stroke="#0ea5e9" stroke-width="14" stroke-linecap="round"/>
                    <text x="256" y="410" text-anchor="middle" font-family="Georgia, serif" font-size="42" font-weight="700" fill="#0f172a">Nova</text>
                </svg>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>From brief to brand kit in four steps</h2>
        <ol class="steps">
            <li><h3>1 · Brand brief</h3><p>Company name, tagline, industry, mood chips, palette and symbol preference.</p></li>
            <li><h3>2 · Concept gallery</h3><p>Six original procedural SVG concepts; deterministic and reproducible from the brief seed.</p></li>
            <li><h3>3 · Refine</h3><p>Typeface, palette, lockup and layer visibility with light/dark preview.</p></li>
            <li><h3>4 · Export</h3><p>Safe SVG and transparent PNG exports, with licence and provenance recorded server-side.</p></li>
        </ol>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <h2>Starter palettes</h2>
        <div class="palette-row">
            <?php foreach ($palettes as $p): $colors = json_decode((string)$p['colors'], true) ?: []; ?>
                <div class="palette-chip">
                    <strong><?= e($p['name']) ?></strong>
                    <span class="swatches">
                        <?php foreach (array_slice($colors, 0, 5) as $c): ?><i style="background:<?= e($c) ?>"></i><?php endforeach; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Simple pricing</h2>
        <div class="plan-grid">
            <?php foreach ($plans as $plan): $features = json_decode((string)$plan['features'], true) ?: []; ?>
                <article class="plan-card">
                    <h3><?= e($plan['name']) ?></h3>
                    <p class="price"><?= e($plan['currency']) ?> <?= e(number_format((float)$plan['price_monthly'], 2)) ?><span>/month</span></p>
                    <ul>
                        <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
                    </ul>
                    <a class="btn <?= $plan['slug'] === 'free' ? 'btn-primary' : 'btn-ghost' ?>" href="/auth/register">Choose <?= e($plan['name']) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="muted small">Free tier includes monthly generation and export credits. Paid plans add higher allowances and brand-kit ZIP exports.</p>
    </div>
</section>
