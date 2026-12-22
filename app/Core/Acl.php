<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Permission catalog. Role maps are the authoritative in-code default; the
 * roles/role_permissions tables seed the same grants for admin inspection.
 */
class Acl
{
    public const PERMISSIONS = [
        'dashboard.view'      => 'View own dashboard',
        'brief.create'        => 'Create brand briefs',
        'brief.view'          => 'View own briefs',
        'concept.view'        => 'View own concepts',
        'concept.generate'   => 'Generate concepts',
        'editor.use'          => 'Use the SVG editor',
        'export.create'      => 'Create exports',
        'export.download'    => 'Download own exports',
        'billing.view'       => 'View plan and usage',
        'profile.edit'        => 'Edit own profile',
        'admin.view'          => 'View admin dashboard',
        'admin.users'         => 'Manage users',
        'admin.plans'         => 'Manage plans',
        'admin.settings'     => 'Manage settings',
        'admin.audit'         => 'View audit log',
        'admin.jobs'          => 'Manage jobs',
        'admin.moderate'     => 'Moderate exports and messages',
    ];

    public static function roleGrants(?string $role): array
    {
        $user = [
            'dashboard.view', 'brief.create', 'brief.view', 'concept.view', 'concept.generate',
            'editor.use', 'export.create', 'export.download', 'billing.view', 'profile.edit',
        ];
        $admin = array_merge($user, [
            'admin.view', 'admin.users', 'admin.plans', 'admin.settings',
            'admin.audit', 'admin.jobs', 'admin.moderate',
        ]);
        if ($role === 'admin') {
            return $admin;
        }
        if ($role === 'user') {
            return $user;
        }
        return []; // guests / unknown roles have no app permissions
    }

    public static function allows(?string $role, string $permission): bool
    {
        return in_array($permission, self::roleGrants($role), true);
    }
}
