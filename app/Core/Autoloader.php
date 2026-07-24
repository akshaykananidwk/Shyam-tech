<?php
/**
 * PSR-4 style lightweight autoloader for the S.M. e-commerce platform.
 * Maps namespaces to directories so no external Composer autoload is required.
 *
 * Namespace map:
 *   App\Core\*        -> app/Core/*
 *   App\Models\*      -> app/Models/*
 *   App\Controllers\* -> app/Controllers/*
 *   App\Services\*    -> app/Services/*
 */

declare(strict_types=1);

namespace App\Core;

final class Autoloader
{
    /** @var array<string,string> namespace prefix => base directory */
    private array $prefixes = [];

    public function addNamespace(string $prefix, string $baseDir): void
    {
        $prefix = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;
        $this->prefixes[$prefix] = $baseDir;
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    public function loadClass(string $class): bool
    {
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (str_starts_with($class, $prefix)) {
                $relative = substr($class, strlen($prefix));
                $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
                if (is_file($file)) {
                    require $file;
                    return true;
                }
            }
        }
        return false;
    }
}
