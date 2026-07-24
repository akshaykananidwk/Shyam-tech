<?php
/**
 * Smart GitHub auto-update system.
 *
 * Responsibilities:
 *   - Read/write update config (repo, branch, PAT) — token is AES-256 encrypted
 *     by the Setting model.
 *   - Check GitHub for the latest commit and build a changelog / changed-file
 *     list against the currently-installed commit.
 *   - Perform a one-click update: backup -> download zip -> extract -> replace
 *     (honouring protected files) -> migrate -> clear cache -> bump version ->
 *     log. Any failure triggers an automatic rollback from the fresh backup.
 *
 * All HTTP calls use cURL. All steps report progress through a callback so the
 * admin UI can show a live progress bar.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Core\Database;

final class GitHubUpdater
{
    private string $basePath;
    private BackupService $backup;
    private MigrationRunner $migrations;

    /** Files/folders that must never be overwritten by an update. */
    public const DEFAULT_PROTECTED = [
        'config/config.php',
        '.env',
        'public/uploads',
        'backups',
        'storage',
        'public/install/installed.lock',
    ];

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->backup = new BackupService($this->basePath);
        $this->migrations = new MigrationRunner($this->basePath);
    }

    // ---------------------------------------------------------------- config

    public function config(): array
    {
        return [
            'repo'    => (string) Setting::get('github_repo', ''),
            'branch'  => (string) Setting::get('github_branch', 'main'),
            'token'   => (string) Setting::get('github_token', ''),
            'version' => (string) Setting::get('app_version', '1.0.0'),
            'commit'  => (string) Setting::get('installed_commit', ''),
        ];
    }

    public function saveConfig(string $repo, string $branch, ?string $token): void
    {
        Setting::set('github_repo', $this->normaliseRepo($repo));
        Setting::set('github_branch', $branch !== '' ? $branch : 'main');
        // Only overwrite the token when a new one is supplied.
        if ($token !== null && trim($token) !== '') {
            Setting::set('github_token', trim($token));
        }
    }

    /** Extract "owner/repo" from a full URL or return the value unchanged. */
    private function normaliseRepo(string $repo): string
    {
        $repo = trim($repo);
        if (preg_match('#github\.com[:/]+([^/]+/[^/.]+)#i', $repo, $m)) {
            return $m[1];
        }
        return trim($repo, '/');
    }

    /** Protected list = defaults + any custom entries saved by the admin. */
    public function protectedList(): array
    {
        $custom = (string) Setting::get('update_protected_extra', '');
        $extra = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $custom) ?: []));
        return array_values(array_unique(array_merge(self::DEFAULT_PROTECTED, $extra)));
    }

    // ---------------------------------------------------------- check update

    /**
     * Query GitHub for the latest commit and compute the diff vs installed.
     * @return array{ok:bool,message:string,...}
     */
    public function checkForUpdate(): array
    {
        $cfg = $this->config();
        if ($cfg['repo'] === '') {
            return ['ok' => false, 'message' => 'GitHub repository is not configured yet.'];
        }

        $latest = $this->api("/repos/{$cfg['repo']}/commits/{$cfg['branch']}");
        if (!$latest['ok']) {
            return ['ok' => false, 'message' => 'GitHub API error: ' . $latest['message']];
        }
        $commit = $latest['data'];
        $newSha = $commit['sha'] ?? '';
        $installedSha = $cfg['commit'];

        $upToDate = ($installedSha !== '' && $installedSha === $newSha);

        $changedFiles = [];
        $changelog = [];
        if ($installedSha !== '' && !$upToDate) {
            $cmp = $this->api("/repos/{$cfg['repo']}/compare/{$installedSha}...{$newSha}");
            if ($cmp['ok']) {
                foreach ($cmp['data']['files'] ?? [] as $f) {
                    $changedFiles[] = ['file' => $f['filename'] ?? '', 'status' => $f['status'] ?? ''];
                }
                foreach ($cmp['data']['commits'] ?? [] as $c) {
                    $changelog[] = [
                        'sha'     => substr($c['sha'] ?? '', 0, 7),
                        'message' => $c['commit']['message'] ?? '',
                        'author'  => $c['commit']['author']['name'] ?? '',
                        'date'    => $c['commit']['author']['date'] ?? '',
                    ];
                }
            }
        }

        return [
            'ok'             => true,
            'up_to_date'     => $upToDate,
            'current_version'=> $cfg['version'],
            'installed_commit' => $installedSha ? substr($installedSha, 0, 7) : '(unknown)',
            'new_commit'     => substr($newSha, 0, 7),
            'new_commit_full'=> $newSha,
            'commit_message' => $commit['commit']['message'] ?? '',
            'author'         => $commit['commit']['author']['name'] ?? '',
            'date'           => $commit['commit']['author']['date'] ?? '',
            'changed_files'  => $changedFiles,
            'changelog'      => $changelog,
            'message'        => $upToDate ? 'You are up to date ✓' : 'A new update is available.',
        ];
    }

    // ---------------------------------------------------------------- update

    /**
     * Run the full update pipeline. $progress(step, percent, status, ok) is
     * invoked after every step so the UI can render a live progress bar.
     *
     * @param callable(string,int,string,bool):void $progress
     * @return array{ok:bool,message:string,log:array<int,array>,rolled_back:bool}
     */
    public function runUpdate(callable $progress, ?int $adminId = null, string $adminName = ''): array
    {
        $cfg = $this->config();
        $log = [];
        $record = function (string $step, int $pct, string $status, bool $ok = true) use (&$log, $progress) {
            $log[] = ['step' => $step, 'percent' => $pct, 'status' => $status, 'ok' => $ok];
            $progress($step, $pct, $status, $ok);
        };

        if ($cfg['repo'] === '') {
            return ['ok' => false, 'message' => 'Repository not configured.', 'log' => $log, 'rolled_back' => false];
        }

        // 0. Maintenance mode ON.
        $this->setMaintenance(true);
        $record('maintenance', 5, 'Maintenance mode enabled.');

        // 1. Backup.
        $record('backup', 10, 'Creating backup (files + database)…');
        $backupMeta = $this->backup->createFull('pre-update');
        if (!$backupMeta['ok']) {
            $this->setMaintenance(false);
            $record('backup', 10, 'Backup failed — update aborted for safety.', false);
            return ['ok' => false, 'message' => 'Backup failed; nothing was changed.', 'log' => $log, 'rolled_back' => false];
        }
        $record('backup', 25, 'Backup created: ' . basename($backupMeta['dir']));

        $tmpZip = $this->basePath . '/storage/cache/update_' . date('His') . '.zip';
        $extractDir = $this->basePath . '/storage/cache/update_' . date('His') . '_x';

        try {
            // 2. Download.
            $record('download', 30, 'Downloading update from GitHub…');
            if (!$this->downloadZip($cfg['repo'], $cfg['branch'], $tmpZip)) {
                throw new \RuntimeException('Failed to download the update archive from GitHub.');
            }
            $record('download', 50, 'Download complete (' . $this->humanSize(filesize($tmpZip) ?: 0) . ').');

            // 3. Extract.
            $record('extract', 55, 'Extracting archive…');
            $root = $this->extractZip($tmpZip, $extractDir);
            if ($root === null) {
                throw new \RuntimeException('Failed to extract the update archive.');
            }
            $record('extract', 65, 'Archive extracted.');

            // 4. Replace files (respect protected list).
            $record('apply', 70, 'Applying new files…');
            $applied = $this->copyTree($root, $this->basePath, $this->protectedList());
            $record('apply', 82, "Applied {$applied} file(s). Protected files preserved.");

            // 5. Migrations.
            $record('migrate', 85, 'Running database migrations…');
            $migResults = $this->migrations->runPending();
            foreach ($migResults as $m) {
                if (!$m['ok']) {
                    throw new \RuntimeException('Migration failed (' . $m['file'] . '): ' . $m['message']);
                }
            }
            $record('migrate', 90, count($migResults) . ' migration(s) applied.');

            // 6. Clear cache/temp.
            $this->clearCache();
            $record('cache', 93, 'Cache and temp cleared.');

            // 7. Bump version.
            $newVersion = $this->readVersionFromTree($root) ?: $this->bumpVersion($cfg['version']);
            Setting::set('app_version', $newVersion);
            Setting::set('installed_commit', $this->resolveHeadSha($cfg));
            $record('version', 96, "Version updated to {$newVersion}.");

            // 8. Log + maintenance OFF.
            $this->writeUpdateLog($cfg['version'], $newVersion, $this->resolveHeadSha($cfg), $adminId, $adminName, 'success', 'Update completed.');
            $this->cleanup($tmpZip, $extractDir);
            $this->setMaintenance(false);
            $record('done', 100, 'Update completed successfully ✓');

            return ['ok' => true, 'message' => "Updated to {$newVersion}.", 'log' => $log, 'rolled_back' => false];
        } catch (\Throwable $e) {
            // ---- AUTO ROLLBACK ----
            $record('error', 95, 'Error: ' . $e->getMessage(), false);
            $record('rollback', 96, 'Rolling back files and database from backup…', true);

            $filesOk = $backupMeta['files_zip'] ? $this->backup->restoreFiles($backupMeta['files_zip'], $this->protectedList()) : false;
            $dbOk = $backupMeta['db_sql'] ? $this->backup->restoreDatabase($backupMeta['db_sql']) : false;

            $this->cleanup($tmpZip, $extractDir);
            $this->clearCache();
            $this->writeUpdateLog($cfg['version'], $cfg['version'], '', $adminId, $adminName, 'rolled_back', $e->getMessage());
            $this->setMaintenance(false);

            $msg = 'Update failed and was rolled back. ' . ($filesOk && $dbOk ? 'Site restored to the previous version.' : 'Please verify the site and restore manually if needed.');
            $record('rollback', 100, $msg, $filesOk && $dbOk);
            return ['ok' => false, 'message' => $msg, 'log' => $log, 'rolled_back' => true];
        }
    }

    /** Manual restore from a chosen backup set folder. */
    public function restoreBackup(string $backupDirName): array
    {
        $dir = $this->basePath . '/backups/' . basename($backupDirName);
        if (!is_dir($dir)) {
            return ['ok' => false, 'message' => 'Backup not found.'];
        }
        $this->setMaintenance(true);
        $filesOk = is_file($dir . '/files.zip') && $this->backup->restoreFiles($dir . '/files.zip', $this->protectedList());
        $dbOk = is_file($dir . '/database.sql') && $this->backup->restoreDatabase($dir . '/database.sql');
        $this->clearCache();
        $this->setMaintenance(false);
        return [
            'ok'      => $filesOk || $dbOk,
            'message' => 'Restore finished. Files: ' . ($filesOk ? 'OK' : 'skipped') . ', Database: ' . ($dbOk ? 'OK' : 'skipped') . '.',
        ];
    }

    // ---------------------------------------------------------------- HTTP

    /** @return array{ok:bool,data:array,message:string,status:int} */
    private function api(string $endpoint): array
    {
        $cfg = $this->config();
        $url = 'https://api.github.com' . $endpoint;
        $headers = [
            'User-Agent: SM-Ecommerce-Updater',
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($cfg['token'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $cfg['token'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'data' => [], 'message' => $err ?: 'Network error.', 'status' => 0];
        }
        $data = json_decode((string) $body, true);
        if ($status >= 200 && $status < 300 && is_array($data)) {
            return ['ok' => true, 'data' => $data, 'message' => 'OK', 'status' => $status];
        }
        $message = is_array($data) ? ($data['message'] ?? 'HTTP ' . $status) : 'HTTP ' . $status;
        return ['ok' => false, 'data' => is_array($data) ? $data : [], 'message' => $message, 'status' => $status];
    }

    private function downloadZip(string $repo, string $branch, string $dest): bool
    {
        $cfg = $this->config();
        $url = "https://api.github.com/repos/{$repo}/zipball/{$branch}";
        $headers = ['User-Agent: SM-Ecommerce-Updater'];
        if ($cfg['token'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $cfg['token'];
        }
        $fp = fopen($dest, 'w');
        if ($fp === false) {
            return false;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE           => $fp,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 300,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        return $ok !== false && $status >= 200 && $status < 300 && filesize($dest) > 0;
    }

    /** Extract a zip and return the path to its single top-level folder. */
    private function extractZip(string $zipPath, string $destDir): ?string
    {
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return null;
        }
        @mkdir($destDir, 0775, true);
        $zip->extractTo($destDir);
        $topFolder = $zip->getNameIndex(0);
        $zip->close();

        // GitHub zipballs wrap everything in "owner-repo-sha/".
        $first = $topFolder ? explode('/', $topFolder)[0] : '';
        $root = $first ? $destDir . '/' . $first : $destDir;
        return is_dir($root) ? $root : $destDir;
    }

    /** Recursively copy $src into $dst, skipping protected paths. Returns count. */
    private function copyTree(string $src, string $dst, array $protected): int
    {
        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $relative = ltrim(str_replace($src, '', $item->getPathname()), '/\\');
            $relativeUnix = str_replace('\\', '/', $relative);
            if ($this->pathProtected($relativeUnix, $protected)) {
                continue;
            }
            $target = $dst . '/' . $relativeUnix;
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    @mkdir($target, 0775, true);
                }
            } else {
                $dir = dirname($target);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                if (@copy($item->getPathname(), $target)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function pathProtected(string $relativePath, array $protected): bool
    {
        foreach ($protected as $p) {
            $p = trim(str_replace('\\', '/', $p), '/');
            if ($p !== '' && ($relativePath === $p || str_starts_with($relativePath, $p . '/'))) {
                return true;
            }
        }
        return false;
    }

    // ---------------------------------------------------------------- misc

    private function setMaintenance(bool $on): void
    {
        $flag = $this->basePath . '/storage/maintenance.flag';
        if ($on) {
            @file_put_contents($flag, date('c'));
        } elseif (is_file($flag)) {
            @unlink($flag);
        }
    }

    private function clearCache(): void
    {
        foreach (glob($this->basePath . '/storage/cache/*') ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            } elseif (is_dir($f)) {
                $this->rrmdir($f);
            }
        }
    }

    private function cleanup(string $zip, string $dir): void
    {
        if (is_file($zip)) {
            @unlink($zip);
        }
        if (is_dir($dir)) {
            $this->rrmdir($dir);
        }
    }

    private function rrmdir(string $dir): void
    {
        foreach (glob($dir . '/*') ?: [] as $f) {
            is_dir($f) ? $this->rrmdir($f) : @unlink($f);
        }
        @rmdir($dir);
    }

    private function readVersionFromTree(string $root): ?string
    {
        $file = $root . '/VERSION';
        if (is_file($file)) {
            $v = trim((string) file_get_contents($file));
            return $v !== '' ? $v : null;
        }
        return null;
    }

    private function bumpVersion(string $current): string
    {
        $parts = array_map('intval', explode('.', $current));
        while (count($parts) < 3) {
            $parts[] = 0;
        }
        $parts[2]++;
        return implode('.', $parts);
    }

    private function resolveHeadSha(array $cfg): string
    {
        $latest = $this->api("/repos/{$cfg['repo']}/commits/{$cfg['branch']}");
        return $latest['ok'] ? ($latest['data']['sha'] ?? '') : '';
    }

    private function writeUpdateLog(?string $from, ?string $to, string $sha, ?int $adminId, string $adminName, string $status, string $message): void
    {
        try {
            Database::instance()->execute(
                'INSERT INTO update_logs (from_version, to_version, commit_sha, admin_id, admin_name, status, message, created_at)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$from, $to, $sha, $adminId, $adminName, $status, $message, date('Y-m-d H:i:s')]
            );
        } catch (\Throwable $e) {
            logger('Could not write update log: ' . $e->getMessage(), 'warning');
        }
    }

    public function updateLogs(int $limit = 20): array
    {
        try {
            return Database::instance()->select('SELECT * FROM update_logs ORDER BY id DESC LIMIT ' . (int) $limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $b = (float) $bytes;
        while ($b >= 1024 && $i < count($units) - 1) {
            $b /= 1024;
            $i++;
        }
        return round($b, 1) . ' ' . $units[$i];
    }
}
