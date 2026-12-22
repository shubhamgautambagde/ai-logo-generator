<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\PermissionException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuthTokenModel;
use App\Models\PlanModel;
use App\Models\UserModel;
use App\Services\MailService;
use App\Services\NotificationService;
use App\Services\RateLimiter;

class AuthController extends Controller
{
    public function registerForm(Request $req)
    {
        if (Auth::check()) {
            return $this->redirect('/app/dashboard');
        }
        return $this->view('auth/register', ['title' => 'Create your account', 'layout' => 'public'], 'public');
    }

    public function register(Request $req)
    {
        $data = $req->input();
        $minPw = (int)config('security.password_min_length', 10);
        $v = Validator::make($data, [
            'name'            => 'required|max:120|alpha',
            'email'           => 'required|email|max:190',
            'password'        => 'required|min:' . $minPw,
            'password_confirm' => 'required|same:password',
        ]);
        if ($v->fails()) {
            Session::keepOld($data);
            Session::flash('errors', $v->errors());
            return $this->redirect('/auth/register');
        }
        $email = strtolower(trim($data['email']));
        if (UserModel::findByEmail($email)) {
            Session::keepOld($data);
            Session::flash('errors', ['email' => ['An account with this email already exists.']]);
            return $this->redirect('/auth/register');
        }
        if (!preg_match('/[A-Za-z]/', $data['password']) || !preg_match('/\d/', $data['password'])) {
            Session::keepOld($data);
            Session::flash('errors', ['password' => ['Use at least one letter and one digit.']]);
            return $this->redirect('/auth/register');
        }

        $free = PlanModel::bySlug('free') ?? PlanModel::active()[0] ?? null;
        $user = Db::transaction(function () use ($data, $email, $free) {
            $workspaceId = Db::insert('workspaces', [
                'owner_user_id' => null,
                'name'          => $data['name'] . ' Workspace',
                'plan_id'       => $free['id'] ?? null,
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            $userId = UserModel::create([
                'workspace_id'   => $workspaceId,
                'email'          => $email,
                'password_hash'  => password_hash($data['password'], PASSWORD_DEFAULT),
                'full_name'      => trim($data['name']),
                'role'           => 'user',
                'status'         => 'active',
                'plan_id'        => $free['id'] ?? null,
                'credits_balance' => 0,
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            Db::update('workspaces', ['owner_user_id' => $userId], 'id = :id', ['id' => $workspaceId]);
            Db::insert('workspace_members', [
                'workspace_id' => $workspaceId,
                'user_id'      => $userId,
                'role'         => 'owner',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            if ($free) {
                Db::insert('subscriptions', [
                    'user_id' => $userId, 'plan_id' => $free['id'], 'status' => 'active',
                    'provider' => 'none', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            return UserModel::find($userId);
        });

        UserModel::migrateGuestRows((int)$user['id'], Session::guestId());
        Auth::login($user);
        Audit::log('auth.register', 'user', (int)$user['id']);
        NotificationService::push((int)$user['id'], 'welcome', 'Welcome to AI Logo Generator', 'Create your first brand brief to generate logo concepts.');
        $this->flashOk('Welcome aboard! Your workspace is ready.');
        return $this->redirect('/app/dashboard');
    }

    public function loginForm(Request $req)
    {
        if (Auth::check()) {
            return $this->redirect('/app/dashboard');
        }
        return $this->view('auth/login', ['title' => 'Sign in', 'next' => (string)($req->query['next'] ?? '')], 'public');
    }

    public function login(Request $req)
    {
        $data = $req->input();
        $v = Validator::make($data, ['email' => 'required|email', 'password' => 'required']);
        if ($v->fails()) {
            Session::keepOld($data);
            Session::flash('errors', $v->errors());
            return $this->redirect('/auth/login');
        }
        try {
            $user = Auth::attempt($data['email'], $data['password']);
        } catch (PermissionException $e) {
            Session::keepOld(['email' => $data['email']]);
            Session::flash('error', $e->getMessage());
            return $this->redirect('/auth/login');
        }
        $next = (string)($data['next'] ?? '');
        if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
            $next = '/app/dashboard';
        }
        Audit::log('auth.login', 'user', (int)$user['id']);
        return $this->redirect($next === '' ? '/app/dashboard' : $next);
    }

    public function logout(Request $req)
    {
        Auth::logout();
        $this->flashOk('You have been signed out.');
        return $this->redirect('/');
    }

    public function forgotForm(Request $req)
    {
        return $this->view('auth/forgot', ['title' => 'Reset your password'], 'public');
    }

    public function forgot(Request $req)
    {
        $data = $req->input();
        $v = Validator::make($data, ['email' => 'required|email']);
        if ($v->fails()) {
            Session::flash('errors', $v->errors());
            return $this->redirect('/auth/forgot-password');
        }
        RateLimiter::check('reset', strtolower($data['email']) . '|' . \App\Core\Security::clientIp(),
            (int)config('security.reset_max_attempts', 3), (int)config('security.reset_window_seconds', 300));

        $user = UserModel::findByEmail($data['email']);
        if ($user && $user['status'] === 'active') {
            $plain = random_token(24);
            AuthTokenModel::createReset((int)$user['id'], $plain);
            $link = rtrim((string)config('app.url', ''), '/') . '/auth/reset-password?token=' . $plain;
            MailService::send($user['email'], 'Reset your AI Logo Generator password',
                "Use this link to choose a new password (valid for 1 hour):\n{$link}\n\nIf you did not request this, ignore the message.");
            Audit::log('auth.password_reset_requested', 'user', (int)$user['id']);
        }
        // Generic message regardless of lookup result (no account enumeration).
        $this->flashOk('If that email exists, a reset link has been queued. Mail is written to storage/logs/mail.log until SMTP is configured.');
        return $this->redirect('/auth/forgot-password');
    }

    public function resetForm(Request $req)
    {
        $token = (string)($req->query['token'] ?? '');
        $record = $token !== '' ? AuthTokenModel::findValidReset($token) : null;
        if (!$record) {
            $this->flashError('This reset link is invalid or has expired. Request a new one.');
            return $this->redirect('/auth/forgot-password');
        }
        return $this->view('auth/reset', ['title' => 'Choose a new password', 'token' => $token], 'public');
    }

    public function reset(Request $req)
    {
        $data = $req->input();
        $minPw = (int)config('security.password_min_length', 10);
        $v = Validator::make($data, [
            'token'             => 'required',
            'password'         => 'required|min:' . $minPw,
            'password_confirm' => 'required|same:password',
        ]);
        if ($v->fails()) {
            Session::flash('errors', $v->errors());
            return $this->redirect('/auth/reset-password?token=' . urlencode((string)$data['token']));
        }
        $record = AuthTokenModel::findValidReset($data['token']);
        if (!$record) {
            $this->flashError('This reset link is invalid or has expired.');
            return $this->redirect('/auth/forgot-password');
        }
        UserModel::update((int)$record['user_id'], [
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        AuthTokenModel::consumeReset((int)$record['id']);
        Audit::log('auth.password_reset_completed', 'user', (int)$record['user_id']);
        $this->flashOk('Password updated. Please sign in with your new password.');
        return $this->redirect('/auth/login');
    }
}
