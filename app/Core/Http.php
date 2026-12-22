<?php
declare(strict_types=1);

namespace App\Core;

class Request
{
    public string $method;
    public string $path;
    public array $query;
    public array $post;
    public array $json;
    public array $files;
    public array $headers;

    public function __construct(string $method, string $path, array $query, array $post, array $json, array $files, array $headers)
    {
        $this->method = strtoupper($method);
        $this->path = '/' . trim($path, '/');
        $this->query = $query;
        $this->post = $post;
        $this->json = $json;
        $this->files = $files;
        $this->headers = $headers;
    }

    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper((string)$_POST['_method']);
        }
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = trim(rawurldecode($path), '/');
        $base = trim((string)Config::get('app.base_path', ''), '/');
        if ($base !== '' && strncmp($path, $base . '/', strlen($base) + 1) === 0) {
            $path = substr($path, strlen($base) + 1);
        }

        $json = [];
        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode((string)file_get_contents('php://input'), true);
            $json = is_array($decoded) ? $decoded : [];
        }

        $headers = [];
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                $headers[strtolower($k)] = (string)$v;
            }
        } else {
            foreach ($_SERVER as $k => $v) {
                if (strncmp($k, 'HTTP_', 5) === 0) {
                    $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = (string)$v;
                }
            }
        }

        return new self($method, '/' . trim($path, '/'), $_GET, $_POST, $json, $_FILES, $headers);
    }

    public function input(?string $key = null, $default = null)
    {
        $merged = array_merge($this->query, $this->post, $this->json);
        if ($key === null) {
            return $merged;
        }
        return $merged[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function json(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->json;
        }
        return $this->json[$key] ?? $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function wantsJson(): bool
    {
        $accept = (string)($this->headers['accept'] ?? '');
        return str_contains($accept, 'application/json')
            || strtolower((string)($this->headers['x-requested-with'] ?? '')) === 'xmlhttprequest'
            || str_starts_with($this->path, '/api/');
    }
}

class Response
{
    public int $status = 200;
    public array $headers = [];
    public string $body = '';
    public ?string $file = null;
    public ?string $downloadName = null;
    public ?string $downloadMime = null;

    public static function make(string $body = '', int $status = 200, array $headers = []): self
    {
        $r = new self();
        $r->body = $body;
        $r->status = $status;
        $r->headers = $headers;
        return $r;
    }

    public static function json($data, int $status = 200): self
    {
        return self::make(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function view(string $template, array $data = [], string $layout = 'public'): self
    {
        return self::make(View::render($template, $data, $data['title'] ?? '', $layout));
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return self::make('', $status, ['Location' => $to]);
    }

    public static function download(string $absolutePath, string $name, string $mime): self
    {
        $r = new self();
        $r->file = $absolutePath;
        $r->downloadName = $name;
        $r->downloadMime = $mime;
        return $r;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
        }
        foreach ($this->headers as $name => $value) {
            if (!headers_sent()) {
                header("$name: $value");
            }
        }
        if ($this->file !== null) {
            header('Content-Type: ' . $this->downloadMime);
            header('Content-Disposition: attachment; filename="' . rawurlencode($this->downloadName) . '"');
            header('Content-Length: ' . filesize($this->file));
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
            readfile($this->file);
            return;
        }
        echo $this->body;
    }
}
