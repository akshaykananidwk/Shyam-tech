<?php
/**
 * Helpers for JSON responses and redirects.
 */

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, int $status = 302): never
    {
        header('Location: ' . $url, true, $status);
        exit;
    }

    public static function abort(int $status, string $message = ''): never
    {
        http_response_code($status);
        $view = __DIR__ . '/../Views/errors/' . $status . '.php';
        if (is_file($view)) {
            include $view;
        } else {
            echo '<h1>' . $status . '</h1><p>' . Security::e($message) . '</p>';
        }
        exit;
    }
}
