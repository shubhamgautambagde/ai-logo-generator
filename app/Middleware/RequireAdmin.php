<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\PermissionException;
use App\Core\Request;

class RequireAdmin
{
    public static function handle(Request $req): void
    {
        if (!Auth::check()) {
            throw new \App\Core\LoginRequiredException('/auth/login');
        }
        if (!Auth::isAdmin()) {
            throw new PermissionException('Administrator access required.');
        }
    }
}
