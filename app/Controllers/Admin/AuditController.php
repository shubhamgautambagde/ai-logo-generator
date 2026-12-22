<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Db;
use App\Core\Request;
use App\Core\Security;
use App\Models\AuditModel;
use App\Models\ContactModel;
use App\Models\ExportModel;
use App\Models\GenJobModel;
use App\Models\QueueModel;

class AuditController extends Controller
{
    public function index(Request $req)
    {
        $filters = [
            'action'     => (string)($req->query['action'] ?? ''),
            'entity_type' => (string)($req->query['entity_type'] ?? ''),
        ];
        $page = max(1, (int)($req->query['page'] ?? 1));
        $perPage = 25;
        return $this->view('admin/audit', [
            'title'   => 'Audit log',
            'nav'     => 'audit',
            'entries' => AuditModel::filtered($filters, $perPage, ($page - 1) * $perPage),
            'total'   => AuditModel::countFiltered($filters),
            'filters' => $filters,
            'page'    => $page,
        ], 'admin');
    }

    public function jobs(Request $req)
    {
        return $this->view('admin/jobs', [
            'title'      => 'Jobs queue',
            'nav'        => 'jobs',
            'queue'      => QueueModel::recent(30),
            'generation' => GenJobModel::recent(30),
            'stats'      => GenJobModel::stats(),
        ], 'admin');
    }

    public function retryJob(Request $req, array $params)
    {
        $id = (int)$params['id'];
        Db::query('UPDATE job_queue SET status = "pending", attempts = attempts + 1, last_error = NULL, run_after = NOW() WHERE id = ?', [$id]);
        Audit::log('admin.job_retry', 'job_queue', $id);
        $this->flashOk('Job #' . $id . ' requeued.');
        return $this->redirect('/admin/jobs');
    }

    public function messages(Request $req)
    {
        return $this->view('admin/messages', [
            'title'    => 'Contact messages',
            'nav'      => 'messages',
            'messages' => ContactModel::list(['status' => (string)($req->query['status'] ?? '')], 50, 0),
        ], 'admin');
    }

    public function moderationExports(Request $req)
    {
        return $this->view('admin/exports', [
            'title'   => 'Export moderation',
            'nav'     => 'exports',
            'exports' => ExportModel::recent(100),
        ], 'admin');
    }

    public function deleteExport(Request $req, array $params)
    {
        $row = ExportModel::find((int)$params['id']);
        if ($row) {
            $absolute = APP_ROOT . '/storage/private/' . $row['file_path'];
            if (is_file($absolute)) {
                @unlink(Security::safePath(APP_ROOT . '/storage/private/exports', basename($absolute)));
            }
            ExportModel::delete((int)$row['id']);
            Audit::log('admin.export_deleted', 'export', (int)$row['id'], ['format' => $row['format']]);
            $this->flashOk('Export record #' . $row['id'] . ' and file removed.');
        }
        return $this->redirect('/admin/exports');
    }
}
