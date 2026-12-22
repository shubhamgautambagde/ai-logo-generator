<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $template, array $data = [], string $title = '', string $layout = 'public'): string
    {
        $file = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new NotFoundException("View template missing: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string)ob_get_clean();

        if ($layout === '') {
            return $content;
        }
        $layoutFile = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            return $content;
        }
        $currentUser = Config::installed() ? (Auth::user() ?? null) : null;
        $flash = Session::flash();
        $pageTitle = $title ?: ($data['title'] ?? Config::get('app.name', 'AI Logo Generator'));
        $nav = $data['nav'] ?? '';
        ob_start();
        require $layoutFile;
        return (string)ob_get_clean();
    }
}
