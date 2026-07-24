<?php
/**
 * Admin — Smart GitHub Auto-Update (flagship).
 * @var array  $config     ['repo','branch','token','version','commit']
 * @var bool   $hasToken
 * @var array  $protected  Protected path strings never overwritten by an update.
 * @var array  $logs       update_logs rows: from_version,to_version,commit_sha,admin_name,status,message,created_at
 * @var array  $backups    Rows: name,path,size,created,tag
 * @var string $phpVersion
 */
$config = $config ?? [];
$protected = $protected ?? [];
$logs = $logs ?? [];
$backups = $backups ?? [];

$fmtSize = static function ($bytes): string {
    $bytes = (float) $bytes;
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    return number_format($bytes / 1024, 1) . ' KB';
};
$statusBadge = static function (string $status): string {
    return match ($status) {
        'success'     => 'bg-success',
        'failed'      => 'bg-danger',
        'rolled_back' => 'bg-warning text-dark',
        default       => 'bg-secondary',
    };
};
?>
<div class="row g-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Installed version</div>
            <div class="stat-value">v<?= e((string) ($config['version'] ?? '—')) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Installed commit</div>
            <div class="stat-value" style="font-size:1.1rem;"><code><?= e((string) ($config['commit'] ?? '') ?: 'unknown') ?></code></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">PHP version</div>
            <div class="stat-value"><?= e((string) $phpVersion) ?></div>
        </div>
    </div>
</div>

<p class="text-muted small mt-3">
    <i class="bi bi-info-circle"></i>
    One-click update flow: <strong>backup</strong> (files + database) →
    <strong>download</strong> from GitHub → <strong>apply</strong> changes (protected paths untouched) →
    <strong>migrate</strong> the database → <strong>version bump</strong>.
    If any step fails, the previous backup is <strong>automatically rolled back</strong>.
</p>

<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-git"></i> Repository Configuration</h2>
    <form method="post" action="<?= e(base_url('/admin/system-update/save-config')) ?>">
        <?= csrf_field() ?>
        <div class="mb-2">
            <label class="form-label">GitHub repository</label>
            <input type="text" name="github_repo" class="form-control" value="<?= e((string) ($config['repo'] ?? '')) ?>" placeholder="owner/repo or full GitHub URL">
        </div>
        <div class="mb-2">
            <label class="form-label">Branch</label>
            <input type="text" name="github_branch" class="form-control" value="<?= e((string) ($config['branch'] ?? 'main')) ?>">
        </div>
        <div class="mb-2">
            <label class="form-label">GitHub token</label>
            <input type="password" name="github_token" class="form-control" value="" placeholder="Personal access token" autocomplete="new-password">
            <div class="form-text">Token is stored AES-256 encrypted.</div>
            <?php if (!empty($hasToken)): ?>
                <div class="text-success small mt-1"><i class="bi bi-check-circle"></i> A token is saved — leave blank to keep it.</div>
            <?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label">Extra protected paths</label>
            <textarea name="protected_extra" class="form-control" rows="3" placeholder="One path per line, e.g.&#10;.env&#10;config/local.php&#10;storage/uploads"></textarea>
            <div class="form-text">These files will never be overwritten by an update.</div>
        </div>
        <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">Save Settings</button>
    </form>

    <hr>
    <div class="small text-muted mb-1">Currently protected paths:</div>
    <div class="d-flex flex-wrap gap-1">
        <?php if (empty($protected)): ?>
            <span class="text-muted small">None configured.</span>
        <?php else: foreach ($protected as $path): ?>
            <code class="badge bg-light text-dark border"><?= e((string) $path) ?></code>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-cloud-arrow-down"></i> Check &amp; Update</h2>
    <button id="btnCheckUpdate" class="btn btn-outline-primary"><i class="bi bi-search"></i> Check for Update</button>
    <div id="updateResult" class="mt-3"></div>
    <div id="updateProgressWrap" hidden>
        <div class="progress mb-2">
            <div id="updateProgressBar" class="progress-bar" style="width:0%">0%</div>
        </div>
        <div id="updateProgressLog" class="progress-log"></div>
    </div>
</div>

<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-archive"></i> Backups</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Tag</th>
                    <th>Size</th>
                    <th>Created</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No backups yet.</td></tr>
                <?php else: foreach ($backups as $bk): ?>
                    <tr>
                        <td><code><?= e((string) $bk['name']) ?></code></td>
                        <td><span class="badge bg-light text-dark"><?= e((string) ($bk['tag'] ?? '—')) ?></span></td>
                        <td><?= e($fmtSize($bk['size'] ?? 0)) ?></td>
                        <td class="small text-muted"><?= e((string) ($bk['created'] ?? '—')) ?></td>
                        <td class="text-end">
                            <form method="post" action="<?= e(base_url('/admin/system-update/rollback')) ?>" onsubmit="return confirm('This will restore files and database from this backup. Continue?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="backup" value="<?= e((string) $bk['name']) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box p-3">
    <h2 class="h6 mb-3"><i class="bi bi-clock-history"></i> Update History</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Admin</th>
                    <th>Version</th>
                    <th>Status</th>
                    <th>Message</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No update history.</td></tr>
                <?php else: foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-muted"><?= e((string) ($log['created_at'] ?? '—')) ?></td>
                        <td><?= e((string) ($log['admin_name'] ?? '—')) ?></td>
                        <td class="small">
                            v<?= e((string) ($log['from_version'] ?? '?')) ?>
                            <i class="bi bi-arrow-right"></i>
                            v<?= e((string) ($log['to_version'] ?? '?')) ?>
                        </td>
                        <td><span class="badge-status badge <?= e($statusBadge((string) ($log['status'] ?? ''))) ?>"><?= e((string) ($log['status'] ?? '')) ?></span></td>
                        <td class="small"><?= e((string) ($log['message'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
