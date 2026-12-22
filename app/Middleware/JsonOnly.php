<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\NotFoundException;
use App\Core\Request;

class JsonOnly
{
    public static function handle(Request $req): void
    {
        if (!$req->wantsJson()) {
            throw new NotFoundException('JSON endpoint only.');
        }
    }
}
