<?php
declare(strict_types=1);

/**
 * Fictional demo data for local evaluation. Safe to re-run (idempotent by email).
 * Usage after install: php8.3 database/seeds/demo_seed.php
 * Demo login (local only, change/delete before any public use):
 *   email:    demo@example.test
 *   password: DemoPassw0rd!
 */
require __DIR__ . '/../../app/bootstrap.php';

use App\Core\Db;
use App\Models\ConceptModel;
use App\Models\ExportModel;
use App\Models\GenJobModel;
use App\Models\LayerModel;
use App\Models\PaletteModel;
use App\Models\PlanModel;
use App\Models\ProjectModel;
use App\Models\BriefModel;
use App\Models\UserModel;
use App\Services\ExportService;
use App\Services\LogoGenerator;

$email = 'demo@example.test';
$user = UserModel::findByEmail($email);
if (!$user) {
    $free = PlanModel::bySlug('free');
    $wsId = Db::insert('workspaces', [
        'name' => 'Demo Workspace', 'plan_id' => $free['id'] ?? null, 'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ]);
    $userId = UserModel::create([
        'workspace_id'  => $wsId,
        'email'         => $email,
        'password_hash' => password_hash('DemoPassw0rd!', PASSWORD_DEFAULT),
        'full_name'     => 'Demo Creator',
        'role'          => 'user',
        'status'        => 'active',
        'plan_id'       => $free['id'] ?? null,
        'email_verified_at' => date('Y-m-d H:i:s'),
        'created_at'    => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s'),
    ]);
    Db::update('workspaces', ['owner_user_id' => $userId], 'id = :id', ['id' => $wsId]);
    Db::insert('workspace_members', ['workspace_id' => $wsId, 'user_id' => $userId, 'role' => 'owner', 'created_at' => date('Y-m-d H:i:s')]);
    $user = UserModel::find($userId);
    echo "Created demo user #{$userId}.\n";
} else {
    echo "Demo user already exists (#{$user['id']}); adding a new sample project.\n";
}

$palette = PaletteModel::system()[0] ?? ['colors' => ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc']];
$briefPayload = [
    'company_name' => 'Demo Roast Co',
    'tagline'      => 'Small-batch morning coffee',
    'industry'     => 'food',
    'mood'         => ['bold', 'warm'],
    'symbol_style' => 'monogram',
    'audience'     => 'urban coffee drinkers',
];

Db::transaction(function () use ($user, $palette, $briefPayload) {
    $briefId = BriefModel::create([
        'user_id' => $user['id'],
        'company_name' => $briefPayload['company_name'],
        'tagline' => $briefPayload['tagline'],
        'industry' => $briefPayload['industry'],
        'mood' => json_encode($briefPayload['mood']),
        'symbol_style' => $briefPayload['symbol_style'],
        'audience' => $briefPayload['audience'],
        'preferred_palette_id' => $palette['id'] ?? null,
        'status' => 'ready',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
    $projectId = ProjectModel::create([
        'brief_id' => $briefId, 'user_id' => $user['id'],
        'name' => $briefPayload['company_name'] . ' project', 'status' => 'concepts_ready',
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ]);
    $jobId = GenJobModel::create([
        'brief_id' => $briefId, 'project_id' => $projectId, 'status' => 'succeeded',
        'engine' => 'local_svg', 'seed' => $briefId, 'attempts' => 1, 'result_count' => 6,
        'created_at' => date('Y-m-d H:i:s'), 'started_at' => date('Y-m-d H:i:s'), 'finished_at' => date('Y-m-d H:i:s'),
    ]);
    $concepts = LogoGenerator::generate($briefId, $briefPayload, $palette);
    foreach ($concepts as $seq => $concept) {
        $cid = ConceptModel::create([
            'project_id' => $projectId, 'seq_no' => $seq + 1, 'title' => $concept['title'],
            'seed' => $concept['seed'], 'engine_version' => '1.0', 'style_key' => $concept['style_key'],
            'summary' => json_encode($concept['summary']), 'status' => 'active', 'created_at' => date('Y-m-d H:i:s'),
        ]);
        LayerModel::replaceForConcept($cid, $concept['layers']);
    }
    $first = ConceptModel::forProject($projectId)[0] ?? null;
    if ($first) {
        $layers = LayerModel::forConcept((int)$first['id']);
        $svg = ExportService::buildSvg($first, $layers, ['lockup' => $concepts[0]['summary']['lockup'] ?? 'horizontal']);
        $stored = ExportService::storeSvg($svg);
        ExportModel::create([
            'project_id' => $projectId, 'concept_id' => $first['id'], 'user_id' => $user['id'],
            'format' => 'svg', 'width' => 640, 'height' => 320,
            'file_path' => 'exports/svg/' . $stored['name'], 'file_size' => $stored['size'],
            'sha256' => $stored['sha256'], 'license_kind' => 'standard', 'status' => 'ready',
            'provenance' => json_encode(['engine' => 'local_svg', 'seed' => $first['seed'], 'demo' => true]),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
});

echo "Demo brief, six concepts and one sample export created.\n";
