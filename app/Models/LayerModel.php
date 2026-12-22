<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class LayerModel extends Model
{
    protected static ?string $table = 'logo_layers';

    /**
     * Returns hydrated layer arrays compatible with LogoGenerator::buildSvg:
     * each row gains kind/shape/attrs(z)/z/visible keys from the stored JSON.
     */
    public static function forConcept(int $conceptId): array
    {
        $rows = Db::all(
            'SELECT * FROM logo_layers WHERE concept_id = ? ORDER BY z_index ASC, id ASC',
            [$conceptId]
        );
        $hydrated = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string)($row['attrs'] ?? ''), true);
            if (!is_array($decoded)) {
                $decoded = [];
            }
            // Backwards-compatible shapes: legacy rows stored raw attrs directly.
            $attrs = isset($decoded['attrs']) && is_array($decoded['attrs'])
                ? $decoded['attrs']
                : $decoded;
            $hydrated[] = [
                'kind'    => $row['layer_type'] === 'text' ? 'text' : 'shape',
                'shape'   => $decoded['shape'] ?? null,
                'content' => $row['content'],
                'attrs'   => $attrs,
                'z'       => (int)$row['z_index'],
                'visible' => (int)$row['visible'] === 1,
                'name'    => $row['name'],
            ];
        }
        return $hydrated;
    }

    /** Replace all layers for a concept inside one transaction (editor save). */
    public static function replaceForConcept(int $conceptId, array $layers): void
    {
        \App\Core\Db::transaction(function () use ($conceptId, $layers) {
            Db::delete('logo_layers', 'concept_id = :c', ['c' => $conceptId]);
            foreach ($layers as $index => $layer) {
                $kind = ($layer['kind'] ?? $layer['layer_type'] ?? 'shape') === 'text' ? 'text' : 'shape';
                $shape = $layer['shape'] ?? null;
                $attrs = is_array($layer['attrs'] ?? null) ? $layer['attrs'] : [];
                Db::insert('logo_layers', [
                    'concept_id' => $conceptId,
                    'layer_type' => $kind,
                    'name'       => substr((string)($layer['name'] ?? 'layer'), 0, 80),
                    'z_index'    => (int)($layer['z'] ?? $layer['z_index'] ?? $index),
                    'visible'    => array_key_exists('visible', $layer) && !$layer['visible'] ? 0 : 1,
                    'attrs'      => json_encode(['shape' => $shape, 'attrs' => $attrs], JSON_UNESCAPED_UNICODE),
                    'content'    => $layer['content'] ?? null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });
    }
}
