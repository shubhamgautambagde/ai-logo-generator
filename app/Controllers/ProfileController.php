<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuthTokenModel;
use App\Models\ExportModel;
use App\Models\ProjectModel;
use App\Models\UserModel;

class ProfileController extends Controller
{
    public function show(Request $req)
    {
        $user = Auth::user();
        return $this->view('app/profile', [
            'title'     => 'Profile & security',
            'nav'       => 'profile',
            'user'      => $user,
            'sessions'  => AuthTokenModel::activeSessions((int)$user['id']),
        ], 'app');
    }

    public function update(Request $req)
    {
        $user = Auth::user();
        $data = $req->input();
        $v = Validator::make($data, [
            'full_name' => 'required|max:120|alpha',
            'locale'    => 'in:en,de,es,fr',
            'timezone'  => 'max:64',
        ]);
        if ($v->fails()) {
            Session::flash('errors', $v->errors());
            return $this->redirect('/app/profile');
        }
        UserModel::update((int)$user['id'], [
            'full_name' => trim($data['full_name']),
            'locale'    => $data['locale'] ?? $user['locale'],
            'timezone'  => $data['timezone'] ?? $user['timezone'],
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log('profile.updated', 'user', (int)$user['id']);
        $this->flashOk('Profile saved.');
        return $this->redirect('/app/profile');
    }

    public function password(Request $req)
    {
        $user = Auth::user();
        $data = $req->input();
        $minPw = (int)config('security.password_min_length', 10);
        $v = Validator::make($data, [
            'current_password'  => 'required',
            'password'          => 'required|min:' . $minPw,
            'password_confirm'  => 'required|same:password',
        ]);
        if ($v->fails()) {
            Session::flash('errors', $v->errors());
            return $this->redirect('/app/profile');
        }
        if (!password_verify($data['current_password'], $user['password_hash'])) {
            Session::flash('errors', ['current_password' => ['Current password is incorrect.']]);
            return $this->redirect('/app/profile');
        }
        UserModel::update((int)$user['id'], [
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        Audit::log('profile.password_changed', 'user', (int)$user['id']);
        $this->flashOk('Password changed.');
        return $this->redirect('/app/profile');
    }

    public function dataExport(Request $req)
    {
        $user = Auth::user();
        $payload = [
            'account' => [
                'id' => $user['id'], 'email' => $user['email'], 'full_name' => $user['full_name'],
                'locale' => $user['locale'], 'timezone' => $user['timezone'], 'created_at' => $user['created_at'],
            ],
            'projects' => ProjectModel::listFor((int)$user['id'], Session::guestId(), 200, 0),
            'exports'  => ExportModel::listFor((int)$user['id'], Session::guestId(), 200, 0),
            'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
        Audit::log('profile.data_exported', 'user', (int)$user['id']);
        return Response::make(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            200,
            ['Content-Type' => 'application/json; charset=utf-8', 'Content-Disposition' => 'attachment; filename="logo-generator-data-export.json"']
        );
    }

    public function delete(Request $req)
    {
        $user = Auth::user();
        $data = $req->input();
        if (!password_verify((string)($data['password'] ?? ''), $user['password_hash'])) {
            Session::flash('errors', ['password' => ['Password confirmation is incorrect.']]);
            return $this->redirect('/app/profile');
        }
        UserModel::softDelete((int)$user['id']);
        Audit::log('account.deleted', 'user', (int)$user['id']);
        Auth::logout();
        $this->flashOk('Your account has been scheduled for deletion. Personal rows are anonymized on the next cleanup run.');
        return $this->redirect('/');
    }
}
