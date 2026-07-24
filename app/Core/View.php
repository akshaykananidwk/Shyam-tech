<?php
/**
 * Simple PHP template renderer with layout support. Views live in app/Views.
 * Data passed to render() is extracted into local variables. Always escape
 * output with e() (see helpers.php) to prevent XSS.
 */

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $basePath = '';
    /** @var array<string,mixed> shared data available to every view */
    private static array $shared = [];

    public static function setBasePath(string $path): void
    {
        self::$basePath = rtrim($path, '/');
    }

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * Render a view inside an optional layout.
     * @param array<string,mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::renderPartial($view, $data);

        if ($layout === null) {
            return $content;
        }

        return self::renderPartial($layout, array_merge($data, ['content' => $content]));
    }

    public static function renderPartial(string $view, array $data = []): string
    {
        $file = self::$basePath . '/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view} ({$file})");
        }

        extract(self::$shared, EXTR_SKIP);
        extract($data, EXTR_OVERWRITE);

        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}
