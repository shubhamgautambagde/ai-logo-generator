<?php
declare(strict_types=1);

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

class RouterTest
{
    public static function run(): array
    {
        $assertions = 0;

        $router = new Router();
        $router->get('/ping', function () {
            return Response::make('pong');
        });
        $router->post('/api/echo', function (Request $req) {
            return Response::json(['ok' => true]);
        }, ['csrf' => false]);

        ob_start();
        $router->dispatch(new Request('GET', '/ping', [], [], [], [], []));
        $body = ob_get_clean();
        test_assert($body === 'pong', 'known GET route resolves to handler', $assertions);

        ob_start();
        $router->dispatch(new Request('GET', '/does-not-exist', [], [], [], [], []));
        $notFound = ob_get_clean();
        test_assert(str_contains($notFound, '404'), 'unknown route renders 404 page', $assertions);

        return ['assertions' => $assertions];
    }
}
