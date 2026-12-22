<?php /** @var array $exports */ ?>
<div class="page-head"><h1>Export history</h1></div>
<?php if (!$exports): ?>
    <div class="panel empty-state">
        No exports yet. Open a concept in the editor and download an SVG or transparent PNG.
    </div>
<?php else: ?>
    <div class="panel">
        <table class="data-table">
            <thead><tr><th>#</th><th>Format</th><th>Size</th><th>Dimensions</th><th>Licence</th><th>Source</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($exports as $row): $prov = json_decode((string)$row['provenance'], true) ?: []; ?>
                <tr>
                    <td><?= (int)$row['id'] ?></td>
                    <td><span class="badge"><?= e($row['format']) ?></span></td>
                    <td><?= number_format((int)$row['file_size']) ?> B</td>
                    <td><?= (int)$row['width'] ?> × <?= (int)$row['height'] ?></td>
                    <td><?= e($row['license_kind']) ?></td>
                    <td class="muted small"><?= e($prov['concept_title'] ?? $prov['engine'] ?? '') ?></td>
                    <td><?= e(htmldatetime($row['created_at'])) ?></td>
                    <td><a href="/app/exports/<?= (int)$row['id'] ?>/download/<?= e($row['format']) ?>">Download</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
