<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\PermissionException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Models\ConceptModel;
use App\Models\ExportModel;
use App\Models\LayerModel;
use App\Models\PlanModel;
use App\Models\ProjectModel;
use App\Services\ExportService;
use App\Services\QuotaService;

class ExportController extends Controller
{
    public function index(Request $req)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $exports = ExportModel::listFor($uid, $gid, 50, 0);
        return $this->view('app/exports/index', [
            'title'   => 'Exports',
            'nav'     => 'exports',
            'exports' => $exports,
        ], 'app');
    }

    /** No-JS fallback: server-rendered SVG export. */
    public function store(Request $req)
    {
        $data = $req->input();
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)($data['project_id'] ?? 0), $uid, $gid);
        if (!$project) {
            throw new PermissionException('Project not found.');
        }
        $row = $this->createSvgExport($project, (int)($data['concept_id'] ?? $project['selected_concept_id']));
        $this->flashOk('SVG exported. Record #' . $row['id'] . ' added to your export history.');
        return $this->redirect('/app/exports');
    }

    public function apiPrepare(Request $req)
    {
        $data = array_merge($req->input(), $req->json());
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)($data['project_id'] ?? 0), $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        QuotaService::assertAvailable(Auth::user(), $gid, 'export');
        $format = $data['format'] === 'png' ? 'png' : 'svg';

        if ($format === 'png') {
            return $this->json(['data' => ['ready' => true, 'format' => 'png',
                'remaining' => QuotaService::remaining(Auth::user(), $gid, 'export'),
                'next' => 'Upload the rendered PNG blob to /api/export/png.']]);
        }
        $row = $this->createSvgExport($project, (int)($data['concept_id'] ?? $project['selected_concept_id']));
        return $this->json(['data' => [
            'id'         => $row['id'],
            'format'     => 'svg',
            'download_url' => '/app/exports/' . $row['id'] . '/download/svg',
            'remaining'  => QuotaService::remaining(Auth::user(), $gid, 'export'),
        ]], 201);
    }

    public function apiPng(Request $req)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $project = ProjectModel::owned((int)($req->input('project_id') ?? 0), $uid, $gid);
        if (!$project) {
            return $this->json(['error' => ['code' => 'not_found', 'message' => 'Project not found.']], 404);
        }
        QuotaService::assertAvailable(Auth::user(), $gid, 'export');
        $maxBytes = (int)config('uploads.max_bytes', 2_097_152);
        $stored = ExportService::storePng($req->file('png'), $maxBytes, (int)config('uploads.max_image_px', 2048));

        $conceptId = (int)($req->input('concept_id') ?? $project['selected_concept_id'] ?? 0);
        $concept = ConceptModel::owned($conceptId, (int)$project['id']);
        $rowId = ExportModel::create([
            'project_id' => (int)$project['id'],
            'concept_id'  => $conceptId ?: null,
            'user_id'    => $uid,
            'guest_id'   => $gid,
            'format'     => 'png',
            'width'      => $stored['width'],
            'height'     => $stored['height'],
            'file_path'  => 'exports/png/' . $stored['name'],
            'file_size'  => $stored['size'],
            'sha256'     => $stored['sha256'],
            'license_kind' => 'standard',
            'status'     => 'ready',
            'provenance' => json_encode($this->provenance($project, $concept, 'png', $stored['sha256']), JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        QuotaService::consume(Auth::user(), 'export', 'export', $rowId);
        Audit::log('export.created', 'export', $rowId, ['format' => 'png']);
        return $this->json(['data' => [
            'id'           => $rowId,
            'download_url' => '/app/exports/' . $rowId . '/download/png',
            'remaining'    => QuotaService::remaining(Auth::user(), $gid, 'export'),
        ]], 201);
    }

    public function download(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $row = ExportModel::owned((int)$params['id'], $uid, $gid);
        if (!$row) {
            throw new PermissionException('Export not found.');
        }
        $root = APP_ROOT . '/storage/private/exports';
        $relative = preg_replace('#^exports/#', '', (string)$row['file_path']);
        $candidate = $root . '/' . $relative;
        $real = realpath($candidate);
        $rootReal = realpath($root);
        if ($real === false || $rootReal === false
            || !str_starts_with($real, $rootReal . DIRECTORY_SEPARATOR)) {
            throw new \App\Core\NotFoundException('Export file missing on disk.');
        }
        $absolute = $real;
        $mime = $row['format'] === 'svg' ? 'image/svg+xml' : 'image/png';
        Audit::log('export.downloaded', 'export', (int)$row['id'], ['format' => $row['format']]);
        return Response::download($absolute, 'logo-' . $row['id'] . '.' . $row['format'], $mime);
    }

    private function createSvgExport(array $project, int $conceptId): array
    {
        $concept = ConceptModel::owned($conceptId, (int)$project['id']);
        if (!$concept) {
            throw new PermissionException('Concept not found.');
        }
        $layers = LayerModel::forConcept((int)$concept['id']);
        $config = json_decode((string)($project['config'] ?? '{}'), true) ?: [];
        $svg = ExportService::buildSvg($concept, $layers, $config);
        $stored = ExportService::storeSvg($svg);
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $lockup = $config['lockup'] ?? 'horizontal';
        [$w, $h] = $lockup === 'horizontal' ? [640, 320] : [512, 512];
        $rowId = ExportModel::create([
            'project_id' => (int)$project['id'],
            'concept_id' => (int)$concept['id'],
            'user_id'    => $uid,
            'guest_id'   => $gid,
            'format'     => 'svg',
            'width'      => $w,
            'height'     => $h,
            'file_path'  => 'exports/svg/' . $stored['name'],
            'file_size'  => $stored['size'],
            'sha256'     => $stored['sha256'],
            'license_kind' => 'standard',
            'status'     => 'ready',
            'provenance' => json_encode($this->provenance($project, $concept, 'svg', $stored['sha256']), JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        QuotaService::consume(Auth::user(), 'export', 'export', $rowId);
        return ExportModel::find($rowId);
    }

    private function provenance(array $project, ?array $concept, string $format, string $sha): array
    {
        return [
            'engine'         => 'local_svg',
            'generated_at'  => gmdate('Y-m-d\TH:i:s\Z'),
            'project_id'    => (int)$project['id'],
            'concept_id'    => $concept['id'] ?? null,
            'concept_title' => $concept['title'] ?? null,
            'seed'          => $concept['seed'] ?? null,
            'style_key'     => $concept['style_key'] ?? null,
            'format'        => $format,
            'sha256'        => $sha,
            'license'       => 'standard',
            'note'          => 'Original procedural SVG; verify marks against your jurisdiction before trademark filing.',
        ];
    }
}
