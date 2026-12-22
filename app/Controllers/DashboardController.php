<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Request;
use App\Models\ConceptModel;
use App\Models\ExportModel;
use App\Models\ProjectModel;
use App\Models\BriefModel;
use App\Models\NotificationModel;
use App\Services\QuotaService;

class DashboardController extends Controller
{
    public function index(Request $req)
    {
        $user = Auth::user();
        ['uid' => $uid, 'gid' => $gid] = $this->owner();
        $stats = [
            'briefs'    => (int)Db::scalar('SELECT COUNT(*) FROM brand_briefs WHERE user_id = :u OR guest_id = :g', ['u' => $uid, 'g' => $gid]),
            'projects'  => (int)Db::scalar('SELECT COUNT(*) FROM logo_projects WHERE user_id = :u OR guest_id = :g', ['u' => $uid, 'g' => $gid]),
            'concepts'  => (int)Db::scalar(
                'SELECT COUNT(*) FROM concepts c JOIN logo_projects p ON p.id = c.project_id WHERE p.user_id = :u OR p.guest_id = :g',
                ['u' => $uid, 'g' => $gid]
            ),
            'exports'   => (int)Db::scalar('SELECT COUNT(*) FROM exports WHERE user_id = :u OR guest_id = :g', ['u' => $uid, 'g' => $gid]),
        ];
        $remaining = [
            'generation' => QuotaService::remaining($user, $gid, 'generation'),
            'export'     => QuotaService::remaining($user, $gid, 'export'),
        ];
        return $this->view('app/dashboard', [
            'title'       => 'Dashboard',
            'nav'         => 'dashboard',
            'user'        => $user,
            'stats'       => $stats,
            'remaining'   => $remaining,
            'projects'    => ProjectModel::recentFor($uid, $gid, 6),
            'notifications' => NotificationModel::forUser((int)$uid, 5),
        ], 'app');
    }
}
