<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Models\AuditModel;
use App\Models\ExportModel;
use App\Models\GenJobModel;
use App\Models\UserModel;

class DashboardController extends Controller
{
    public function index(Request $req)
    {
        $userStats = UserModel::stats();
        $exportStats = ExportModel::stats();
        $jobStats = GenJobModel::stats();
        return $this->view('admin/dashboard', [
            'title'     => 'Admin dashboard',
            'nav'       => 'dashboard',
            'userStats' => $userStats,
            'exportStats' => $exportStats,
            'jobStats'  => $jobStats,
            'totals'    => [
                'projects'  => (int)Db::scalar('SELECT COUNT(*) FROM logo_projects'),
                'concepts'  => (int)Db::scalar('SELECT COUNT(*) FROM concepts'),
                'transactions' => (int)Db::scalar('SELECT COUNT(*) FROM payment_transactions'),
            ],
            'recentAudit' => AuditModel::filtered([], 10, 0),
            'recentExports' => ExportModel::recent(8),
            'signupsWeek' => Db::all(
                'SELECT DATE(created_at) AS day, COUNT(*) AS c FROM users
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY day ORDER BY day ASC'
            ),
        ], 'admin');
    }
}
