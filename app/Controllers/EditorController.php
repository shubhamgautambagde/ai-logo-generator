<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\ConceptModel;
use App\Models\LayerModel;
use App\Models\PaletteModel;
use App\Models\ProjectModel;
use App\Services\LogoGenerator;
use App\Services\SvgSanitizer;

class EditorController extends Controller
{
    public function editor(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            throw new NotFoundException('Project not found.');
        }
        $concepts = ConceptModel::forProject((int)$project['id']);
        if (!$concepts) {
            throw new NotFoundException('This project has no concepts yet.');
        }
        $selectedId = $project['selected_concept_id'] ?? $concepts[0]['id'];
        $selected = ConceptModel::owned((int)$selectedId, (int)$project['id']) ?: $concepts[0];
        $layers = LayerModel::forConcept((int)$selected['id']);
        $config = json_decode((string)($project['config'] ?? '{}'), true) ?: [];
        return $this->view('app/editor', [
            'title'     => 'Logo editor',
            'nav'       => 'briefs',
            'project'   => $project,
            'concepts'  => $concepts,
            'selected'  => $selected,
            'layers'    => $layers,
            'config'    => $config,
            'palettes'  => PaletteModel::active(),
            'fonts'     => LogoGenerator::FONTS,
            'lockups'   => LogoGenerator::LOCKUPS,
            'currentSvg' => SvgSanitizer::clean(LogoGenerator::buildSvg($layers, [
                'lockup' => $config['lockup'] ?? 'horizontal',
                'aria'   => $selected['title'],
            ])),
        ], 'app');
    }

    public function apiState(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        $selectedId = $project['selected_concept_id'] ?? null;
        $concept = $selectedId ? ConceptModel::owned((int)$selectedId, (int)$project['id']) : null;
        if (!$concept) {
            $concepts = ConceptModel::forProject((int)$project['id']);
            $concept = $concepts[0] ?? null;
        }
        $layers = $concept ? LayerModel::forConcept((int)$concept['id']) : [];
        return $this->json(['data' => [
            'project' => $project,
            'concept' => $concept,
            'layers' => $layers,
            'config' => json_decode((string)($project['config'] ?? '{}'), true) ?: new \stdClass(),
        ]]);
    }

    public function apiSave(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        $data = array_merge($req->input(), $req->json());
        $v = Validator::make($data, [
            'name'    => 'max:28',
            'tagline' => 'max:60',
            'font'    => 'in:' . implode(',', array_keys(LogoGenerator::FONTS)),
            'lockup'  => 'in:' . implode(',', array_keys(LogoGenerator::LOCKUPS)),
        ]);
        if ($v->fails()) {
            return $this->json(['error' => ['code' => 'validation_failed', 'message' => 'Invalid editor settings.', 'errors' => $v->errors()]], 422);
        }

        $conceptId = (int)($data['concept_id'] ?? $project['selected_concept_id'] ?? 0);
        $concept = ConceptModel::owned($conceptId, (int)$project['id']);
        if (!$concept) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Concept not found.']], 404);
        }

        $brief = [
            'company_name' => $project['company_name'] ?? '',
            'tagline'      => $project['tagline'] ?? '',
            'industry'     => $project['industry'] ?? 'other',
            'mood'         => json_decode((string)($project['mood'] ?? '[]'), true) ?: [],
            'symbol_style' => $project['symbol_style'] ?? 'auto',
            'audience'     => $project['audience'] ?? '',
        ];
        $palette = !empty($project['preferred_palette_id'])
            ? PaletteModel::find((int)$project['preferred_palette_id'])
            : (PaletteModel::system()[0] ?? ['colors' => ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc']]);

        $colors = [];
        foreach (($data['palette_colors'] ?? []) as $i => $hex) {
            if (preg_match('/^#[0-9a-fA-F]{3,6}$/', (string)$hex)) {
                $colors[(int)$i] = strtolower($hex);
            }
        }
        $overrides = [
            'name'           => (string)($data['name'] ?? $brief['company_name']),
            'tagline'        => (string)($data['tagline'] ?? $brief['tagline']),
            'font'           => (string)($data['font'] ?? 'sans'),
            'lockup'         => (string)($data['lockup'] ?? 'horizontal'),
            'palette_colors' => $colors,
            'show_tagline'  => (bool)($data['show_tagline'] ?? true),
            'hidden_layers' => is_array($data['hidden_layers'] ?? null) ? $data['hidden_layers'] : [],
            'style_key'      => $concept['style_key'],
        ];

        [$layers, $meta] = LogoGenerator::layersFor((int)$concept['seed'], $brief, $palette, $overrides['lockup'], $overrides);
        LayerModel::replaceForConcept((int)$concept['id'], $layers);

        $config = [
            'lockup'         => $overrides['lockup'],
            'font'           => $overrides['font'],
            'palette_colors' => $colors,
            'show_tagline'   => $overrides['show_tagline'],
            'name'           => $overrides['name'],
            'tagline'        => $overrides['tagline'],
            'hidden_layers'  => $overrides['hidden_layers'],
        ];
        ProjectModel::update((int)$project['id'], [
            'selected_concept_id' => $concept['id'],
            'config'              => json_encode($config, JSON_UNESCAPED_UNICODE),
            'status'              => 'in_editor',
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        Audit::log('editor.saved', 'concept', (int)$concept['id'], ['project_id' => (int)$project['id']]);

        $svg = SvgSanitizer::clean(LogoGenerator::buildSvg($layers, ['lockup' => $overrides['lockup'], 'aria' => $concept['title']]));
        return $this->json(['data' => ['svg' => $svg, 'layers' => $layers, 'config' => $config]]);
    }
}
