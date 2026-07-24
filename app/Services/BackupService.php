<?php
/**
 * Backup & restore. Produces a ZIP of application files plus a SQL dump of the
 * database into /backups, and can restore either on demand or during an update
 * rollback. Uses only the bundled zip + PDO extensions (no shell exec, so it
 * works on locked-down shared hosting).
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use ZipArchive;

final class BackupService
{
    private string $basePath;
    private string $backupDir;

    /** Folders never included in a code backup (they are data, not code). */
    private const EXCLUDE_DIRS = ['backups', '.git', 'node_modules', 'storage/cache'];

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->backupDir = $this->basePath . '/backups';
        if (!is_dir($this->backupDir)) {
            @mkdir($this->backupDir, 0775, true);
        }
    }

    /**
     * Create a full backup (files zip + database sql). Returns metadata.
     * @return array{ok:bool,dir:string,files_zip:?string,db_sql:?string,message:string}
     */
    public function createFull(string $tag = 'manual'): array
    {
        $stamp = date('Y-m-d_His');
        $setName = "backup_{$stamp}_{$tag}";
        $dir = $this->backupDir . '/' . $setName;
        if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'dir' => $dir, 'files_zip' => null, 'db_sql' => null, 'message' => 'Could not create backup folder.'];
        }

        $zipPath = $dir . '/files.zip';
        $zipOk = $this->zipFiles($zipPath);

        $sqlPath = $dir . '/database.sql';
        $dbOk = $this->dumpDatabase($sqlPath);

        $meta = [
            'ok'        => $zipOk && $dbOk,
            'dir'       => $dir,
            'files_zip' => $zipOk ? $zipPath : null,
            'db_sql'    => $dbOk ? $sqlPath : null,
            'message'   => ($zipOk && $dbOk) ? 'Backup created.' : 'Backup completed with warnings (see log).',
            'created_at'=> date('Y-m-d H:i:s'),
            'tag'       => $tag,
        ];
        file_put_contents($dir . '/meta.json', json_encode($meta, JSON_PRETTY_PRINT));
        return $meta;
    }

    private function zipFiles(string $zipPath): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            logger('Backup: cannot open zip for writing.', 'error');
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->basePath, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $absolute = $file->getPathname();
            $relative = ltrim(str_replace($this->basePath, '', $absolute), '/\\');
            $relativeUnix = str_replace('\\', '/', $relative);

            foreach (self::EXCLUDE_DIRS as $ex) {
                if ($relativeUnix === $ex || str_starts_with($relativeUnix, $ex . '/')) {
                    continue 2;
                }
            }
            if ($file->isDir()) {
                $zip->addEmptyDir($relativeUnix);
            } elseif ($file->isFile()) {
                $zip->addFile($absolute, $relativeUnix);
            }
        }
        $zip->close();
        return is_file($zipPath);
    }

    /** Dump every table (structure + data) to a .sql file using PDO only. */
    public function dumpDatabase(string $sqlPath): bool
    {
        try {
            $db = Database::instance();
            $pdo = $db->pdo();
            $tables = array_map(
                static fn($r) => array_values($r)[0],
                $db->select('SHOW TABLES')
            );

            $fh = fopen($sqlPath, 'w');
            if ($fh === false) {
                return false;
            }
            fwrite($fh, "-- S.M. database dump " . date('c') . "\n");
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n");

            foreach ($tables as $table) {
                $create = $db->first("SHOW CREATE TABLE `{$table}`");
                $createSql = $create['Create Table'] ?? ($create['Create View'] ?? '');
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

                $rows = $db->select("SELECT * FROM `{$table}`");
                foreach ($rows as $row) {
                    $cols = array_map(static fn($c) => "`{$c}`", array_keys($row));
                    $vals = array_map(static function ($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }, array_values($row));
                    fwrite($fh, "INSERT INTO `{$table}` (" . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ");\n");
                }
                fwrite($fh, "\n");
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fh);
            return true;
        } catch (\Throwable $e) {
            logger('DB dump failed: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /** Restore files from a backup zip, honouring the protected list. */
    public function restoreFiles(string $zipPath, array $protected): bool
    {
        if (!is_file($zipPath)) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return false;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_ends_with($name, '/')) {
                continue;
            }
            if ($this->isProtected($name, $protected)) {
                continue;
            }
            $target = $this->basePath . '/' . $name;
            $dir = dirname($target);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $stream = $zip->getStream($name);
            if ($stream) {
                file_put_contents($target, stream_get_contents($stream));
                fclose($stream);
            }
        }
        $zip->close();
        return true;
    }

    /** Restore the database from a .sql dump. */
    public function restoreDatabase(string $sqlPath): bool
    {
        if (!is_file($sqlPath)) {
            return false;
        }
        try {
            $pdo = Database::instance()->pdo();
            $sql = file_get_contents($sqlPath) ?: '';
            // Split on semicolons at line ends. Dumps here are one statement/line.
            $pdo->exec($sql);
            return true;
        } catch (\Throwable $e) {
            // Fallback: execute statement-by-statement.
            try {
                $pdo = Database::instance()->pdo();
                foreach (array_filter(array_map('trim', explode(";\n", file_get_contents($sqlPath) ?: ''))) as $stmt) {
                    if ($stmt !== '' && !str_starts_with($stmt, '--')) {
                        $pdo->exec($stmt);
                    }
                }
                return true;
            } catch (\Throwable $e2) {
                logger('DB restore failed: ' . $e2->getMessage(), 'error');
                return false;
            }
        }
    }

    private function isProtected(string $relativePath, array $protected): bool
    {
        $relativePath = str_replace('\\', '/', $relativePath);
        foreach ($protected as $p) {
            $p = trim(str_replace('\\', '/', $p), '/');
            if ($p === '') {
                continue;
            }
            if ($relativePath === $p || str_starts_with($relativePath, $p . '/')) {
                return true;
            }
        }
        return false;
    }

    /** List existing backup sets, newest first. */
    public function list(): array
    {
        $out = [];
        foreach (glob($this->backupDir . '/backup_*', GLOB_ONLYDIR) ?: [] as $dir) {
            $meta = [];
            if (is_file($dir . '/meta.json')) {
                $meta = json_decode((string) file_get_contents($dir . '/meta.json'), true) ?: [];
            }
            $out[] = [
                'name'    => basename($dir),
                'path'    => $dir,
                'size'    => $this->dirSize($dir),
                'created' => $meta['created_at'] ?? date('Y-m-d H:i:s', filemtime($dir) ?: time()),
                'tag'     => $meta['tag'] ?? '',
            ];
        }
        usort($out, static fn($a, $b) => strcmp($b['name'], $a['name']));
        return $out;
    }

    private function dirSize(string $dir): int
    {
        $size = 0;
        foreach (glob($dir . '/*') ?: [] as $f) {
            $size += is_file($f) ? filesize($f) : 0;
        }
        return $size;
    }
}
