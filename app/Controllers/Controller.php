<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function view(string $template, array $data = [], string $layout = 'public'): Response
    {
        return Response::view($template, $data, $layout);
    }

    protected function json($data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $to, int $status = 302): Response
    {
        return Response::redirect($to, $status);
    }

    protected function flashOk(string $message): void
    {
        Session::flash('ok', $message);
    }

    protected function flashError(string $message): void
    {
        Session::flash('error', $message);
    }

    /** Ownership tuple for records that may belong to a user or a guest session. */
    protected function owner(): array
    {
        return ['uid' => Auth::id(), 'gid' => Session::guestId()];
    }
}
