<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'auth'): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/app/Views/' . $template . '.php';
        $content = ob_get_clean();
        require APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
    }
}
