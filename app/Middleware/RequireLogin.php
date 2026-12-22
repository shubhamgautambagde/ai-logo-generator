<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\LoginRequiredException;
use App\Core\Request;

class RequireLogin
{
    public static function handle(Request $req): void
    {
        if (!Auth::check()) {
            throw new LoginRequiredException('/auth/login');
        }
    }
}
