<section class="section">
    <div class="container">
        <h1>Pricing</h1>
        <p class="lead">Prices, currencies and credits are configured by the site administrator; the figures below are example plan data.</p>
        <div class="plan-grid">
            <?php foreach ($plans as $plan): $features = json_decode((string)$plan['features'], true) ?: []; ?>
                <article class="plan-card <?= $plan['slug'] === 'pro' ? 'plan-featured' : '' ?>">
                    <h3><?= e($plan['name']) ?></h3>
                    <p class="price"><?= e($plan['currency']) ?> <?= e(number_format((float)$plan['price_monthly'], 2)) ?><span>/month</span></p>
                    <ul>
                        <li><?= (int)$plan['credits_per_month'] ?> generation credits / month</li>
                        <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
                    </ul>
                    <a class="btn <?= $plan['slug'] === 'free' ? 'btn-primary' : 'btn-ghost' ?>" href="/auth/register">Get started</a>
                </article>
            <?php endforeach; ?>
        </div>
        <h2>What is included in every plan</h2>
        <ul class="check-list">
            <li>Deterministic local SVG concept generation</li>
            <li>Composition editor with light/dark preview</li>
            <li>Provenance records for every export</li>
            <li>Data export and account deletion on request</li>
        </ul>
    </div>
</section>
