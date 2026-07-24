<?php
/**
 * Global helper functions available throughout the application.
 */

declare(strict_types=1);

use App\Core\Security;
use App\Core\Session;
use App\Models\Setting;

if (!function_exists('e')) {
    /** Escape output for safe HTML rendering. */
    function e(mixed $value): string
    {
        return Security::e($value);
    }
}

if (!function_exists('base_url')) {
    /** Build an absolute URL from the configured APP_URL and a path. */
    function base_url(string $path = ''): string
    {
        $base = rtrim((string) (config('app.url') ?: ''), '/');
        if ($base === '') {
            // Derive from the current request as a fallback.
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $base = $scheme . '://' . $host;
        }
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('upload_url')) {
    function upload_url(string $path): string
    {
        if ($path === '') {
            return asset('img/placeholder.svg');
        }
        return base_url('uploads/' . ltrim($path, '/'));
    }
}

if (!function_exists('config')) {
    /** Dot-notation access to the config array loaded at bootstrap. */
    function config(string $key, mixed $default = null): mixed
    {
        static $config = null;
        if ($config === null) {
            $config = $GLOBALS['__config'] ?? [];
        }
        $segments = explode('.', $key);
        $value = $config;
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }
}

if (!function_exists('setting')) {
    /** Read a value from the settings table (cached per request). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return \App\Core\Csrf::field();
    }
}

if (!function_exists('old')) {
    /** Retrieve previously submitted input after a validation failure. */
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::get('_old', []);
        return $old[$key] ?? $default;
    }
}

if (!function_exists('money')) {
    /** Format a monetary amount using the store currency symbol. */
    function money(float|int|string $amount): string
    {
        $symbol = (string) setting('currency_symbol', '₹');
        return $symbol . number_format((float) $amount, 2);
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? $text : 'item-' . substr(md5($text . microtime()), 0, 6);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        \App\Core\Response::redirect(base_url($path));
    }
}

if (!function_exists('logger')) {
    /** Append a line to storage/logs/app.log. */
    function logger(string $message, string $level = 'info'): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . "] {$level}: {$message}" . PHP_EOL;
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
