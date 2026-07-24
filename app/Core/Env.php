<?php
/**
 * Minimal .env loader. Reads KEY=VALUE pairs, supports quotes and comments.
 * Values are exposed via Env::get(). Never commit the real .env file.
 */

declare(strict_types=1);

namespace App\Core;

final class Env
{
    /** @var array<string,string> */
    private static array $data = [];
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            self::$loaded = true;
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Strip surrounding quotes.
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            self::$data[$key] = $value;
            $_ENV[$key] = $value;
            // putenv() is often disabled via php.ini disable_functions on shared
            // hosting (aaPanel/cPanel). We already keep values in self::$data and
            // $_ENV, so calling it is optional — guard it to stay compatible.
            if (function_exists('putenv')) {
                @\putenv("$key=$value");
            }
        }
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$data)) {
            return self::$data[$key];
        }
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }
        // getenv() may also be disabled on some hosts — guard it too.
        if (function_exists('getenv')) {
            $env = \getenv($key);
            if ($env !== false) {
                return $env;
            }
        }
        return $default;
    }

    public static function all(): array
    {
        return self::$data;
    }
}
