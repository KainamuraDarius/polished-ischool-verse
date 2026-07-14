<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $viewPath = dirname(__DIR__, 2) . '/resources/views/' . str_replace('.', '/', $view) . '.php';
        if (! is_file($viewPath)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout === null) {
            return (string) $content;
        }

        $layoutPath = dirname(__DIR__, 2) . '/resources/views/' . str_replace('.', '/', $layout) . '.php';
        if (! is_file($layoutPath)) {
            throw new \RuntimeException("Layout not found: {$layout}");
        }

        ob_start();
        require $layoutPath;
        return (string) ob_get_clean();
    }
}
