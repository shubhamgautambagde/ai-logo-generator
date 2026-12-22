<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Db;
use App\Core\Request;
use App\Models\PlanModel;
use App\Models\UserModel;

class UsersController extends Controller
{
    public function index(Request $req)
    {
        $filters = [
            'q'      => trim((string)($req->query['q'] ?? '')),
            'role'   => (string)($req->query['role'] ?? ''),
            'status' => (string)($req->query['status'] ?? ''),
        ];
        $page = max(1, (int)($req->query['page'] ?? 1));
        $perPage = 20;
        $users = UserModel::search($filters, $perPage, ($page - 1) * $perPage);
        $total = UserModel::countFiltered($filters);
        return $this->view('admin/users', [
            'title'   => 'Users',
            'nav'     => 'users',
            'users'   => $users,
            'filters' => $filters,
            'total'   => $total,
            'page'    => $page,
            'pages'   => max(1, (int)ceil($total / $perPage)),
            'plans'   => PlanModel::all(),
        ], 'admin');
    }

    public function update(Request $req, array $params)
    {
        $user = UserModel::find((int)$params['id']);
        if (!$user || $user['status'] === 'deleted') {
            $this->flashError('User not found.');
            return $this->redirect('/admin/users');
        }
        $role = in_array($req->input('role'), ['user', 'admin'], true) ? $req->input('role') : $user['role'];
        $status = in_array($req->input('status'), ['active', 'locked'], true) ? $req->input('status') : $user['status'];
        $planId = $req->input('plan_id') ? (int)$req->input('plan_id') : null;
        Db::update('users', [
            'role'      => $role,
            'status'    => $status,
            'plan_id'   => $planId,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $user['id']]);
        Audit::log('admin.user_updated', 'user', (int)$user['id'], ['role' => $role, 'status' => $status, 'plan_id' => $planId]);
        $this->flashOk('User #' . $user['id'] . ' updated.');
        return $this->redirect('/admin/users');
    }
}
