<?php
declare(strict_types=1);

use App\Controllers\Admin\AuditController as AdminAudit;
use App\Controllers\Admin\DashboardController as AdminDashboard;
use App\Controllers\Admin\PlansController as AdminPlans;
use App\Controllers\Admin\SettingsController as AdminSettings;
use App\Controllers\Admin\UsersController as AdminUsers;
use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\BriefController;
use App\Controllers\ConceptController;
use App\Controllers\DashboardController;
use App\Controllers\EditorController;
use App\Controllers\ExportController;
use App\Controllers\ProfileController;
use App\Controllers\PublicController;

/**
 * Web (HTML) routes: [method, path, handler, options].
 * options: middleware[] classes in App\Middleware; csrf=false skips CSRF (webhooks).
 */
return function (App\Core\Router $r): void {
    // Public site (indexable)
    $r->get('/', [PublicController::class, 'home']);
    $r->get('/features', [PublicController::class, 'features']);
    $r->get('/pricing', [PublicController::class, 'pricing']);
    $r->get('/faq', [PublicController::class, 'faq']);
    $r->get('/contact', [PublicController::class, 'contact']);
    $r->post('/contact', [PublicController::class, 'contactSubmit']);
    $r->get('/privacy', [PublicController::class, 'privacy']);
    $r->get('/terms', [PublicController::class, 'terms']);

    // Auth
    $r->get('/auth/register', [AuthController::class, 'registerForm']);
    $r->post('/auth/register', [AuthController::class, 'register']);
    $r->get('/auth/login', [AuthController::class, 'loginForm']);
    $r->post('/auth/login', [AuthController::class, 'login']);
    $r->post('/auth/logout', [AuthController::class, 'logout']);
    $r->get('/auth/forgot-password', [AuthController::class, 'forgotForm']);
    $r->post('/auth/forgot-password', [AuthController::class, 'forgot']);
    $r->get('/auth/reset-password', [AuthController::class, 'resetForm']);
    $r->post('/auth/reset-password', [AuthController::class, 'reset']);

    // Application (guests allowed for draft creation; saved history requires account)
    $r->get('/app/dashboard', [DashboardController::class, 'index'], ['middleware' => ['RequireLogin']]);
    $r->get('/app/briefs', [BriefController::class, 'index']);
    $r->get('/app/briefs/new', [BriefController::class, 'createForm']);
    $r->post('/app/briefs', [BriefController::class, 'store']);
    $r->get('/app/briefs/{id}', [BriefController::class, 'show']);
    $r->get('/app/concepts/{projectId}', [ConceptController::class, 'gallery']);
    $r->get('/app/editor/{projectId}', [EditorController::class, 'editor']);
    $r->get('/app/exports', [ExportController::class, 'index']);
    $r->post('/app/exports', [ExportController::class, 'store']);
    $r->get('/app/exports/{id}/download/{format}', [ExportController::class, 'download']);
    $r->get('/app/billing/plans', [BillingController::class, 'plans'], ['middleware' => ['RequireLogin']]);
    $r->post('/app/billing/checkout', [BillingController::class, 'checkout'], ['middleware' => ['RequireLogin']]);
    $r->get('/app/billing/history', [BillingController::class, 'history'], ['middleware' => ['RequireLogin']]);
    $r->get('/app/profile', [ProfileController::class, 'show'], ['middleware' => ['RequireLogin']]);
    $r->post('/app/profile', [ProfileController::class, 'update'], ['middleware' => ['RequireLogin']]);
    $r->post('/app/profile/password', [ProfileController::class, 'password'], ['middleware' => ['RequireLogin']]);
    $r->get('/app/profile/export', [ProfileController::class, 'dataExport'], ['middleware' => ['RequireLogin']]);
    $r->post('/app/profile/delete', [ProfileController::class, 'delete'], ['middleware' => ['RequireLogin']]);

    // Admin
    $r->get('/admin', [AdminDashboard::class, 'index'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/users', [AdminUsers::class, 'index'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/users/{id}', [AdminUsers::class, 'update'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/plans', [AdminPlans::class, 'index'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/plans/{id}', [AdminPlans::class, 'save'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/settings', [AdminSettings::class, 'index'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/settings', [AdminSettings::class, 'save'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/settings/provider-test', [AdminSettings::class, 'providerTest'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/audit', [AdminAudit::class, 'index'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/jobs', [AdminAudit::class, 'jobs'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/jobs/{id}/retry', [AdminAudit::class, 'retryJob'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/messages', [AdminAudit::class, 'messages'], ['middleware' => ['RequireAdmin']]);
    $r->get('/admin/exports', [AdminAudit::class, 'moderationExports'], ['middleware' => ['RequireAdmin']]);
    $r->post('/admin/exports/{id}/delete', [AdminAudit::class, 'deleteExport'], ['middleware' => ['RequireAdmin']]);
};
