<?php
/**
 * Runs version-wise SQL migrations from /migrations. Every applied file is
 * recorded in the `migrations` table so it never runs twice. Files are applied
 * in filename order (use a sortable prefix like 2025_02_01_120000_add_x.sql).
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class MigrationRunner
{
    private string $migrationsDir;

    public function __construct(string $basePath)
    {
        $this->migrationsDir = rtrim($basePath, '/') . '/migrations';
    }

    /** @return array<int,string> filenames of migrations not yet applied */
    public function pending(): array
    {
        $applied = $this->appliedFilenames();
        $all = glob($this->migrationsDir . '/*.sql') ?: [];
        sort($all);
        $pending = [];
        foreach ($all as $path) {
            $name = basename($path);
            if (!in_array($name, $applied, true)) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    /**
     * Apply all pending migrations. Returns a per-file log.
     * @return array<int,array{file:string,ok:bool,message:string}>
     */
    public function runPending(): array
    {
        $this->ensureLedger();
        $results = [];
        foreach ($this->pending() as $name) {
            $path = $this->migrationsDir . '/' . $name;
            $sql = (string) file_get_contents($path);
            try {
                Database::instance()->pdo()->exec($sql);
                Database::instance()->execute(
                    'INSERT INTO migrations (filename, applied_at) VALUES (?, ?)',
                    [$name, date('Y-m-d H:i:s')]
                );
                $results[] = ['file' => $name, 'ok' => true, 'message' => 'Applied.'];
            } catch (\Throwable $e) {
                $results[] = ['file' => $name, 'ok' => false, 'message' => $e->getMessage()];
                // Stop at the first failing migration so state stays consistent.
                break;
            }
        }
        return $results;
    }

    /** Mark every existing migration as applied without running it (baseline). */
    public function markAllApplied(): void
    {
        $this->ensureLedger();
        $applied = $this->appliedFilenames();
        foreach (glob($this->migrationsDir . '/*.sql') ?: [] as $path) {
            $name = basename($path);
            if (!in_array($name, $applied, true)) {
                Database::instance()->execute(
                    'INSERT INTO migrations (filename, applied_at) VALUES (?, ?)',
                    [$name, date('Y-m-d H:i:s')]
                );
            }
        }
    }

    /** @return array<int,string> */
    private function appliedFilenames(): array
    {
        try {
            $rows = Database::instance()->select('SELECT filename FROM migrations');
            return array_map(static fn($r) => $r['filename'], $rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function ensureLedger(): void
    {
        Database::instance()->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                filename VARCHAR(191) NOT NULL,
                applied_at DATETIME NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY uq_migration (filename)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }
}
