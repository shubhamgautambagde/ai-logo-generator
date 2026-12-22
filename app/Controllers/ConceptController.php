<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Models\ConceptModel;
use App\Models\LayerModel;
use App\Models\ProjectModel;
use App\Services\LogoGenerator;
use App\Services\SvgSanitizer;

class ConceptController extends Controller
{
    public function gallery(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            throw new NotFoundException('Project not found.');
        }
        $concepts = ConceptModel::forProject((int)$project['id']);
        foreach ($concepts as &$concept) {
            $concept['svg'] = $this->conceptSvg($concept);
        }
        unset($concept);
        return $this->view('app/concepts/gallery', [
            'title'    => 'Concept gallery',
            'nav'      => 'briefs',
            'project'  => $project,
            'concepts' => $concepts,
        ], 'app');
    }

    public function apiList(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        $concepts = ConceptModel::forProject((int)$project['id']);
        $out = [];
        foreach ($concepts as $concept) {
            $out[] = [
                'id' => (int)$concept['id'],
                'title' => $concept['title'],
                'style_key' => $concept['style_key'],
                'svg' => $this->conceptSvg($concept),
            ];
        }
        return $this->json(['data' => ['project' => ['id' => $project['id'], 'name' => $project['name']], 'concepts' => $out]]);
    }

    public function apiSelect(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)$params['projectId'], $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        $concept = ConceptModel::owned((int)$params['id'], (int)$project['id']);
        if (!$concept) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Concept not found.']], 404);
        }
        ProjectModel::update((int)$project['id'], [
            'selected_concept_id' => $concept['id'],
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        Audit::log('concept.selected', 'concept', (int)$concept['id'], ['project_id' => (int)$project['id']]);
        return $this->json(['data' => ['selected_concept_id' => (int)$concept['id']]]);
    }

    public function apiSvg(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $concept = ConceptModel::find((int)$params['id']);
        if (!$concept) {
            throw new NotFoundException('Concept not found.');
        }
        $project = ProjectModel::owned((int)$concept['project_id'], $uid, $gid);
        if (!$project) {
            throw new \App\Core\PermissionException('You do not own this concept.');
        }
        $svg = $this->conceptSvg($concept);
        return \App\Core\Response::make($svg, 200, ['Content-Type' => 'image/svg+xml; charset=utf-8', 'Cache-Control' => 'private, no-store']);
    }

    private function conceptSvg(array $concept): string
    {
        $layers = LayerModel::forConcept((int)$concept['id']);
        $summary = json_decode((string)($concept['summary'] ?? '[]'), true) ?: [];
        $lockup = $summary['lockup'] ?? 'horizontal';
        $svg = LogoGenerator::buildSvg($layers, [
            'lockup' => $lockup,
            'aria'   => $concept['title'] ?? 'Logo concept',
        ]);
        return SvgSanitizer::clean($svg);
    }
}
