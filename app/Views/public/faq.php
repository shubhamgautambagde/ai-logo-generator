<section class="section">
    <div class="container narrow">
        <h1>Frequently asked questions</h1>
        <?php $faqs = [
            ['Do I need an account?', 'No. Guests can describe a brief and generate concepts in their current session. Signing up saves history across devices, unlocks plan allowances and enables exports from multiple sessions.'],
            ['How are logos generated?', 'This build uses a deterministic, local procedural SVG engine: brief inputs seed an original geometric composition. No third-party image model or generated raster artwork is embedded.'],
            ['Can I edit the generated concepts?', 'Yes. In the editor you change the name and tagline, typeface, palette colors, lockup and layer visibility, with light and dark preview.'],
            ['What export formats are available?', 'Sanitized vector SVG and transparent PNG. Paid plans add a ZIP brand kit of lockups. Files are stored outside the web root and served only to their owner.'],
            ['Are the marks safe to trademark?', 'The tool produces original compositions, but trademark availability depends on your jurisdiction and category. Run an independent search before registration; the export record documents the source seed and provenance.'],
            ['What happens when I reach my credit limit?', 'Generation and export actions return a clear 402-style message and never overdraw; usage is recorded server-side. Upgrade or wait for the monthly allowance reset.'],
            ['Is there a live payment checkout?', 'Payments are disabled until the administrator connects an authorized gateway. The flow records a pending transaction and shows a disabled state; it never simulates a successful charge.'],
        ]; ?>
        <?php foreach ($faqs as [$q, $a]): ?>
            <details class="faq-item">
                <summary><?= e($q) ?></summary>
                <p><?= e($a) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>
