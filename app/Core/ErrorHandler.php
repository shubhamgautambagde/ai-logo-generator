<?php
declare(strict_types=1);

namespace App\Core;

class ErrorHandler
{
    public static function handleError(int $errno, string $err, string $file, int $line): bool
    {
        if (!(error_reporting() & $errno)) {
            return false;
        }
        throw new \ErrorException($err, 0, $errno, $file, $line);
    }

    public static function handle(\Throwable $e): void
    {
        $status = $e instanceof AppException ? $e->httpStatus : 500;
        self::log($e, $status);

        if (PHP_SAPI === 'cli') {
            throw $e; // keep CLI scripts/tests failing loudly instead of swallowing output
        }

        if (headers_sent()) {
            return; // output already streamed (e.g. CLI tests); logging above is enough
        }

        $req = Request::capture();

        if ($req->wantsJson()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            $message = (Config::isProduction() && $status >= 500)
                ? 'Server error. Please try again later.'
                : $e->getMessage();
            echo json_encode([
                'error' => [
                    'code'    => self::code($e),
                    'message' => $message,
                    'errors'  => $e instanceof AppException ? $e->errors : null,
                ],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($e instanceof LoginRequiredException && $e->redirectTo) {
            header('Location: ' . $e->redirectTo . '?next=' . urlencode($req->path));
            return;
        }

        try {
            $template = Config::installed() && in_array($status, [403, 404], true) ? "errors/$status" : 'errors/error';
            $response = Response::view($template, [
                'title'     => 'Error ' . $status,
                'status'    => $status,
                'exception' => $e,
            ], 'minimal');
            http_response_code($status);
            $response->send();
        } catch (\Throwable $inner) {
            http_response_code(500);
            echo 'Application error. Please check storage/logs/error.log.';
        }
    }

    private static function code(\Throwable $e): string
    {
        $map = [
            ValidationException::class => 'validation_failed',
            PermissionException::class => 'forbidden',
            LoginRequiredException::class => 'unauthenticated',
            NotFoundException::class => 'not_found',
            QuotaException::class => 'quota_exceeded',
            RateLimitException::class => 'rate_limited',
            CsrfException::class => 'csrf_invalid',
            InstallException::class => 'not_installed',
        ];
        return $map[get_class($e)] ?? 'internal_error';
    }

    private static function log(\Throwable $e, int $status): void
    {
        $dir = APP_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] [%d] %s: %s in %s:%d%s%s",
            date('Y-m-d H:i:s'),
            $status,
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            PHP_EOL,
            $status >= 500 ? substr($e->getTraceAsString(), 0, 1200) . PHP_EOL : ''
        );
        @file_put_contents($dir . '/error.log', $line, FILE_APPEND);
    }
}
