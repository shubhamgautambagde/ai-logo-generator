<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\BriefModel;
use App\Models\ConceptModel;
use App\Models\GenJobModel;
use App\Models\LayerModel;
use App\Models\PaletteModel;
use App\Models\ProjectModel;
use App\Services\LogoGenerator;
use App\Services\QuotaService;

class BriefController extends Controller
{
    public const INDUSTRIES = ['technology', 'food', 'fashion', 'health', 'finance', 'education', 'retail', 'media', 'nonprofit', 'other'];
    public const MOODS = ['minimal', 'bold', 'elegant', 'playful', 'techy', 'vintage', 'organic', 'luxury'];
    public const SYMBOLS = ['auto', 'monogram', 'abstract', 'wordmark', 'geometric', 'badge'];

    public function index(Request $req)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $page = max(1, (int)($req->query['page'] ?? 1));
        $briefs = BriefModel::listFor($uid, $gid, 20, ($page - 1) * 20);
        return $this->view('app/briefs/index', [
            'title' => 'Brand briefs',
            'nav'   => 'briefs',
            'briefs' => $briefs,
        ], 'app');
    }

    public function createForm(Request $req)
    {
        return $this->view('app/briefs/form', [
            'title'     => 'New brand brief',
            'nav'       => 'briefs',
            'industries' => self::INDUSTRIES,
            'moods'     => self::MOODS,
            'symbols'  => self::SYMBOLS,
            'palettes' => PaletteModel::active(),
        ], 'app');
    }

    public function store(Request $req)
    {
        $result = $this->runGeneration($req);
        if ($req->wantsJson()) {
            return $this->json(['data' => $result], 201);
        }
        return $this->redirect('/app/concepts/' . $result['project_id']);
    }

    public function apiGenerate(Request $req)
    {
        $result = $this->runGeneration($req);
        return $this->json(['data' => $result], 201);
    }

    public function show(Request $req, array $params)
    {
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $brief = BriefModel::owned((int)$params['id'], $uid, $gid);
        if (!$brief) {
            throw new \App\Core\NotFoundException('Brief not found.');
        }
        $projects = Db::all('SELECT * FROM logo_projects WHERE brief_id = ? ORDER BY id DESC', [$brief['id']]);
        return $this->view('app/briefs/show', [
            'title'    => 'Brief: ' . $brief['company_name'],
            'nav'      => 'briefs',
            'brief'    => $brief,
            'projects' => $projects,
        ], 'app');
    }

    /** Shared happy-path: validate brief, persist records, run local generator, persist concepts. */
    private function runGeneration(Request $req): array
    {
        $data = $req->input();
        $moods = is_array($data['mood'] ?? null) ? array_values(array_intersect($data['mood'], self::MOODS)) : [];
        $v = Validator::make($data, [
            'company_name' => 'required|min:2|max:40|alpha',
            'tagline'      => 'max:120',
            'industry'     => 'required|in:' . implode(',', self::INDUSTRIES),
            'symbol_style' => 'required|in:' . implode(',', self::SYMBOLS),
            'audience'     => 'max:160',
            'palette_id'   => 'int',
        ]);
        if ($v->fails()) {
            throw new \App\Core\ValidationException('Please correct the brief form.', $v->errors());
        }

        $user = Auth::user();
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        QuotaService::assertAvailable($user, $gid, 'generation');

        $palette = null;
        if (!empty($data['palette_id'])) {
            $palette = PaletteModel::find((int)$data['palette_id']);
        }
        if (!$palette) {
            $systems = PaletteModel::system();
            $palette = $systems[0] ?? ['id' => null, 'name' => 'Default', 'colors' => ['#4f46e5', '#7c3aed', '#0ea5e9', '#0f172a', '#f8fafc']];
        }

        $briefPayload = [
            'company_name' => trim($data['company_name']),
            'tagline'      => trim((string)($data['tagline'] ?? '')),
            'industry'     => $data['industry'],
            'mood'         => $moods,
            'symbol_style' => $data['symbol_style'],
            'audience'     => trim((string)($data['audience'] ?? '')),
        ];

        $result = Db::transaction(function () use ($data, $moods, $palette, $uid, $gid, $briefPayload) {
            $briefId = BriefModel::create([
                'user_id'             => $uid,
                'guest_id'            => $gid,
                'company_name'        => $briefPayload['company_name'],
                'tagline'             => $briefPayload['tagline'] ?: null,
                'industry'            => $briefPayload['industry'],
                'mood'                => json_encode($moods, JSON_UNESCAPED_UNICODE),
                'symbol_style'        => $briefPayload['symbol_style'],
                'audience'            => $briefPayload['audience'] ?: null,
                'preferred_palette_id' => $palette['id'] ?? null,
                'brief_data'          => json_encode(['audience' => $briefPayload['audience']], JSON_UNESCAPED_UNICODE),
                'status'              => 'ready',
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);
            $projectId = ProjectModel::create([
                'brief_id'   => $briefId,
                'user_id'    => $uid,
                'guest_id'   => $gid,
                'name'       => $briefPayload['company_name'] . ' project',
                'status'     => 'concepts_ready',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $jobId = GenJobModel::create([
                'brief_id'   => $briefId,
                'project_id' => $projectId,
                'status'     => 'running',
                'engine'     => 'local_svg',
                'seed'       => $briefId,
                'attempts'   => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'started_at' => date('Y-m-d H:i:s'),
            ]);

            $concepts = LogoGenerator::generate($briefId, $briefPayload, $palette);
            $count = 0;
            foreach ($concepts as $seq => $concept) {
                $conceptId = ConceptModel::create([
                    'project_id'    => $projectId,
                    'seq_no'        => $seq + 1,
                    'title'         => $concept['title'],
                    'seed'          => $concept['seed'],
                    'engine_version' => '1.0',
                    'style_key'     => $concept['style_key'],
                    'summary'       => json_encode($concept['summary'], JSON_UNESCAPED_UNICODE),
                    'status'        => 'active',
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
                LayerModel::replaceForConcept($conceptId, $concept['layers']);
                $count++;
            }
            GenJobModel::update($jobId, [
                'status'      => 'succeeded',
                'result_count' => $count,
                'finished_at' => date('Y-m-d H:i:s'),
            ]);
            ProjectModel::update($projectId, ['status' => 'concepts_ready', 'updated_at' => date('Y-m-d H:i:s')]);
            return ['brief_id' => $briefId, 'project_id' => $projectId, 'job_id' => $jobId, 'concept_count' => $count];
        });

        QuotaService::consume($user, 'generation', 'generation_job', $result['job_id']);
        Audit::log('brief.generated', 'project', $result['project_id'], ['concepts' => $result['concept_count']]);
        Session::forget('_old');
        return $result;
    }
}
