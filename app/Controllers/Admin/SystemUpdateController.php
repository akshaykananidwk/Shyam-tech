<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Services\GitHubUpdater;
use App\Services\BackupService;

/**
 * Admin UI for the Smart GitHub Auto-Update system. Only super_admin may
 * actually run updates / rollbacks (checked here in addition to route roles).
 */
final class SystemUpdateController extends Controller
{
    private function updater(): GitHubUpdater
    {
        return new GitHubUpdater(BASE_PATH);
    }

    private function guardSuperAdmin(): void
    {
        if (Auth::adminRole() !== 'super_admin') {
            if ($this->request->wantsJson()) {
                $this->json(['ok' => false, 'message' => 'Only a Super Admin can run system updates.'], 403);
            }
            Session::flash('error', 'Only a Super Admin can run system updates.');
            $this->redirect('/admin/system-update');
        }
    }

    public function index(): string
    {
        $updater = $this->updater();
        $cfg = $updater->config();
        return $this->adminView('admin/system/index', [
            'title'     => 'System Update',
            'config'    => $cfg,
            'hasToken'  => $cfg['token'] !== '',
            'protected' => $updater->protectedList(),
            'logs'      => $updater->updateLogs(15),
            'backups'   => (new BackupService(BASE_PATH))->list(),
            'phpVersion'=> PHP_VERSION,
        ]);
    }

    public function saveConfig(): string
    {
        $this->guardSuperAdmin();
        $this->updater()->saveConfig(
            $this->request->str('github_repo'),
            $this->request->str('github_branch'),
            (string) $this->request->input('github_token', '')
        );
        // Extra protected paths.
        \App\Models\Setting::set('update_protected_extra', $this->request->str('protected_extra'));
        Session::flash('success', 'Update settings saved.');
        $this->redirect('/admin/system-update');
    }

    /** AJAX: check GitHub for a newer commit. */
    public function check(): string
    {
        $this->guardSuperAdmin();
        $this->json($this->updater()->checkForUpdate());
    }

    /**
     * AJAX: run the update. Writes step-by-step progress to a file that the UI
     * polls via progress(), then returns the final result.
     */
    public function run(): string
    {
        $this->guardSuperAdmin();

        $progressFile = BASE_PATH . '/storage/cache/update_progress.json';
        @file_put_contents($progressFile, json_encode(['percent' => 0, 'status' => 'Starting…', 'done' => false, 'ok' => true]));

        // Release the session lock so the progress-poll requests aren't blocked.
        $adminId = Auth::adminId();
        $adminName = (string) (Auth::adminUser()['name'] ?? '');
        session_write_close();

        // These may be disabled via php.ini disable_functions on shared hosting;
        // in PHP 8 a disabled function is undefined and @ does not suppress the
        // fatal Error, so we must guard with function_exists().
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $result = $this->updater()->runUpdate(
            function (string $step, int $percent, string $status, bool $ok) use ($progressFile): void {
                @file_put_contents($progressFile, json_encode([
                    'step'    => $step,
                    'percent' => $percent,
                    'status'  => $status,
                    'ok'      => $ok,
                    'done'    => false,
                ]));
            },
            $adminId,
            $adminName
        );

        @file_put_contents($progressFile, json_encode([
            'percent'     => 100,
            'status'      => $result['message'],
            'ok'          => $result['ok'],
            'done'        => true,
            'rolled_back' => $result['rolled_back'],
        ]));

        $this->json($result);
    }

    /** AJAX: read the current progress file (polled by the UI progress bar). */
    public function progress(): string
    {
        $progressFile = BASE_PATH . '/storage/cache/update_progress.json';
        if (is_file($progressFile)) {
            header('Content-Type: application/json');
            echo (string) file_get_contents($progressFile);
            exit;
        }
        $this->json(['percent' => 0, 'status' => 'Idle', 'done' => false, 'ok' => true]);
    }

    public function rollback(): string
    {
        $this->guardSuperAdmin();
        $result = $this->updater()->restoreBackup($this->request->str('backup'));
        if ($this->request->wantsJson()) {
            $this->json($result);
        }
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/system-update');
    }

    public function backups(): string
    {
        $this->json(['backups' => (new BackupService(BASE_PATH))->list()]);
    }
}
