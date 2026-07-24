<?php
/**
 * =============================================================================
 *  S.M. E-Commerce — One-Click Installer Wizard
 * =============================================================================
 *  Upload the files, open /install in a browser, and follow the 6 steps.
 *  No manual file editing is required. When finished, the installer writes
 *  installed.lock and refuses to run again.
 * =============================================================================
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
session_start();

define('SM_ROOT', dirname(__DIR__, 2));      // project root
define('SM_PUBLIC', dirname(__DIR__));         // public/
define('SM_LOCK', __DIR__ . '/installed.lock');

require __DIR__ . '/sql.php';

// ---- Already installed? -----------------------------------------------------
if (is_file(SM_LOCK) && !isset($_GET['done'])) {
    header('Location: ' . sm_base_url());
    exit;
}

$step = (int) ($_GET['step'] ?? 1);
$action = $_POST['action'] ?? '';
$errors = [];
$notices = [];

// ---- Helpers ----------------------------------------------------------------
function sm_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    // Strip "/install..." to get the app base path.
    $path = preg_replace('#/install.*$#', '', parse_url($uri, PHP_URL_PATH) ?: '/');
    $path = rtrim((string) $path, '/');
    return $scheme . '://' . $host . $path;
}

function sm_install_url(int $step): string
{
    return 'index.php?step=' . $step;
}

function sm_db_connect(array $c): PDO
{
    $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
    return new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/** @return array<int,array{label:string,ok:bool,detail:string,critical:bool}> */
function sm_requirements(): array
{
    $checks = [];
    $checks[] = [
        'label' => 'PHP version ≥ 8.1',
        'ok' => version_compare(PHP_VERSION, '8.1.0', '>='),
        'detail' => 'Found ' . PHP_VERSION,
        'critical' => true,
    ];
    foreach (['pdo', 'pdo_mysql', 'curl', 'zip', 'gd', 'mbstring', 'openssl'] as $ext) {
        $checks[] = [
            'label' => 'Extension: ' . $ext,
            'ok' => extension_loaded($ext),
            'detail' => extension_loaded($ext) ? 'loaded' : 'missing',
            'critical' => in_array($ext, ['pdo', 'pdo_mysql', 'openssl'], true),
        ];
    }
    $writables = [
        'config/ (writable)'          => SM_ROOT . '/config',
        'project root (.env writable)'=> SM_ROOT,
        'storage/ (writable)'         => SM_ROOT . '/storage',
        'backups/ (writable)'         => SM_ROOT . '/backups',
        'public/uploads/ (writable)'  => SM_PUBLIC . '/uploads',
    ];
    foreach ($writables as $label => $path) {
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }
        $ok = is_dir($path) && is_writable($path);
        $checks[] = ['label' => $label, 'ok' => $ok, 'detail' => $ok ? 'writable' : 'NOT writable', 'critical' => true];
    }
    return $checks;
}

// ---- Handle POST actions ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'test_db' || $action === 'save_db') {
        $creds = [
            'host' => trim($_POST['db_host'] ?? '127.0.0.1'),
            'port' => trim($_POST['db_port'] ?? '3306'),
            'name' => trim($_POST['db_name'] ?? ''),
            'user' => trim($_POST['db_user'] ?? ''),
            'pass' => (string) ($_POST['db_pass'] ?? ''),
        ];
        try {
            sm_db_connect($creds);
            $_SESSION['sm_db'] = $creds;
            if ($action === 'test_db') {
                $notices[] = 'Connection successful! You can proceed.';
            } else {
                header('Location: ' . sm_install_url(3));
                exit;
            }
        } catch (Throwable $e) {
            $errors[] = 'Connection failed: ' . $e->getMessage();
        }
        $step = 2;
    }

    if ($action === 'run_schema') {
        $creds = $_SESSION['sm_db'] ?? null;
        if (!$creds) {
            $errors[] = 'Database details are missing. Please go back to Step 2.';
            $step = 2;
        } else {
            try {
                $pdo = sm_db_connect($creds);
                $schema = sm_run_sql_file($pdo, SM_ROOT . '/database/schema.sql');
                if (!$schema['ok']) {
                    throw new RuntimeException('Schema error: ' . $schema['error']);
                }
                $notices[] = "Created database tables ({$schema['count']} statements).";
                if (!empty($_POST['demo'])) {
                    $demo = sm_run_sql_file($pdo, SM_ROOT . '/database/demo_data.sql');
                    if (!$demo['ok']) {
                        throw new RuntimeException('Demo data error: ' . $demo['error']);
                    }
                    $notices[] = "Inserted demo data ({$demo['count']} statements).";
                    $_SESSION['sm_demo'] = true;
                }
                $_SESSION['sm_schema_done'] = true;
                header('Location: ' . sm_install_url(4));
                exit;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
                $step = 3;
            }
        }
    }

    if ($action === 'create_admin') {
        $creds = $_SESSION['sm_db'] ?? null;
        $name = trim($_POST['admin_name'] ?? '');
        $email = filter_var(trim($_POST['admin_email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $pass = (string) ($_POST['admin_pass'] ?? '');
        if (!$creds) {
            $errors[] = 'Database session lost. Restart from Step 2.';
            $step = 2;
        } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $errors[] = 'Enter a name, a valid email, and a password of at least 6 characters.';
            $step = 4;
        } else {
            try {
                $pdo = sm_db_connect($creds);
                $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare('INSERT INTO admin_users (name,email,password,role,is_active,created_at) VALUES (?,?,?,?,1,?)');
                $stmt->execute([$name, $email, $hash, 'super_admin', date('Y-m-d H:i:s')]);
                $_SESSION['sm_admin_done'] = true;
                header('Location: ' . sm_install_url(5));
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Could not create admin: ' . $e->getMessage();
                $step = 4;
            }
        }
    }

    if ($action === 'write_config') {
        $creds = $_SESSION['sm_db'] ?? null;
        if (!$creds) {
            $errors[] = 'Database session lost. Restart from Step 2.';
            $step = 2;
        } else {
            try {
                $appKey = 'base64:' . base64_encode(random_bytes(32));
                $appUrl = sm_base_url();

                // .env
                $env = "APP_ENV=production\nAPP_DEBUG=0\nAPP_URL={$appUrl}\nAPP_KEY={$appKey}\n";
                if (@file_put_contents(SM_ROOT . '/.env', $env) === false) {
                    throw new RuntimeException('Could not write .env (check permissions on the project root).');
                }

                // config/config.php
                $config = "<?php\n"
                    . "// Generated by the S.M. installer on " . date('c') . ". Do not commit.\n"
                    . "declare(strict_types=1);\n"
                    . "return [\n"
                    . "    'app' => [\n"
                    . "        'name'  => 'S.M.',\n"
                    . "        'url'   => " . var_export($appUrl, true) . ",\n"
                    . "        'debug' => false,\n"
                    . "        'timezone' => 'Asia/Kolkata',\n"
                    . "    ],\n"
                    . "    'db' => [\n"
                    . "        'driver'   => 'mysql',\n"
                    . "        'host'     => " . var_export($creds['host'], true) . ",\n"
                    . "        'port'     => " . var_export($creds['port'], true) . ",\n"
                    . "        'database' => " . var_export($creds['name'], true) . ",\n"
                    . "        'username' => " . var_export($creds['user'], true) . ",\n"
                    . "        'password' => " . var_export($creds['pass'], true) . ",\n"
                    . "        'charset'  => 'utf8mb4',\n"
                    . "    ],\n"
                    . "];\n";
                if (@file_put_contents(SM_ROOT . '/config/config.php', $config) === false) {
                    throw new RuntimeException('Could not write config/config.php (check permissions on the config folder).');
                }

                // Store APP_KEY / URL / version in settings and mark migrations applied.
                $pdo = sm_db_connect($creds);
                $pdo->exec("CREATE TABLE IF NOT EXISTS migrations (id INT UNSIGNED NOT NULL AUTO_INCREMENT, filename VARCHAR(191) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY(id), UNIQUE KEY uq_migration(filename)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                foreach (glob(SM_ROOT . '/migrations/*.sql') ?: [] as $m) {
                    $name = basename($m);
                    $st = $pdo->prepare('INSERT IGNORE INTO migrations (filename, applied_at) VALUES (?,?)');
                    $st->execute([$name, date('Y-m-d H:i:s')]);
                }
                $version = trim((string) @file_get_contents(SM_ROOT . '/VERSION')) ?: '1.0.0';
                $up = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                $up->execute(['app_version', $version]);

                $_SESSION['sm_config_done'] = true;
                header('Location: ' . sm_install_url(6));
                exit;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
                $step = 5;
            }
        }
    }

    if ($action === 'finish') {
        @file_put_contents(SM_LOCK, 'Installed at ' . date('c') . "\n");
        // Clear installer session data.
        unset($_SESSION['sm_db'], $_SESSION['sm_schema_done'], $_SESSION['sm_admin_done'], $_SESSION['sm_config_done']);
        header('Location: ' . sm_install_url(6) . '&done=1');
        exit;
    }
}

$steps = [
    1 => 'Requirements',
    2 => 'Database',
    3 => 'Tables & Data',
    4 => 'Admin Account',
    5 => 'Configuration',
    6 => 'Finish',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S.M. Installer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1d3557, #457b9d); min-height: 100vh; }
        .install-card { max-width: 760px; margin: 40px auto; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,.25); }
        .install-head { background: #1d3557; color: #fff; padding: 22px 28px; }
        .install-head h1 { font-weight: 800; margin: 0; font-size: 1.5rem; }
        .stepper { display: flex; flex-wrap: wrap; gap: 6px; padding: 16px 28px; border-bottom: 1px solid #eef0f4; }
        .stepper .s { flex: 1; min-width: 90px; text-align: center; font-size: .78rem; color: #98a2b3; position: relative; }
        .stepper .s .n { width: 30px; height: 30px; border-radius: 50%; background: #e9edf3; color: #7a869a; display: grid; place-items: center; margin: 0 auto 4px; font-weight: 700; }
        .stepper .s.active .n { background: #e63946; color: #fff; }
        .stepper .s.done .n { background: #2a9d8f; color: #fff; }
        .install-body { padding: 28px; }
        .req-row { display: flex; justify-content: space-between; padding: 8px 12px; border-radius: 8px; }
        .req-row.ok { background: #eaf7ef; } .req-row.bad { background: #fdecea; }
        code { color: #c1121f; }
    </style>
</head>
<body>
<div class="install-card">
    <div class="install-head"><h1><i class="bi bi-bag-check"></i> S.M. E-Commerce — Installer</h1>
        <div class="small opacity-75">Production setup wizard</div></div>
    <div class="stepper">
        <?php foreach ($steps as $n => $label): ?>
            <div class="s <?= $n === $step ? 'active' : ($n < $step ? 'done' : '') ?>">
                <div class="n"><?= $n < $step ? '<i class="bi bi-check"></i>' : $n ?></div>
                <?= htmlspecialchars($label) ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="install-body">
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
        <?php foreach ($notices as $n): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($n) ?></div>
        <?php endforeach; ?>

        <?php if ($step === 1):
            $checks = sm_requirements();
            $allCriticalOk = true;
            foreach ($checks as $c) { if ($c['critical'] && !$c['ok']) { $allCriticalOk = false; } }
        ?>
            <h4 class="mb-3">Step 1 — Server Requirements</h4>
            <?php foreach ($checks as $c): ?>
                <div class="req-row <?= $c['ok'] ? 'ok' : 'bad' ?>">
                    <span><?= $c['ok'] ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>' ?>
                        <?= htmlspecialchars($c['label']) ?><?= $c['critical'] ? '' : ' <span class="text-muted">(recommended)</span>' ?></span>
                    <span class="small"><?= htmlspecialchars($c['detail']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="mt-4 d-flex justify-content-end">
                <?php if ($allCriticalOk): ?>
                    <a class="btn btn-primary" href="<?= sm_install_url(2) ?>">Continue <i class="bi bi-arrow-right"></i></a>
                <?php else: ?>
                    <div class="alert alert-warning w-100">Please fix the critical items above (in red), then <a href="<?= sm_install_url(1) ?>">re-check</a>.</div>
                <?php endif; ?>
            </div>

        <?php elseif ($step === 2): $db = $_SESSION['sm_db'] ?? []; ?>
            <h4 class="mb-3">Step 2 — Database Connection</h4>
            <form method="post" action="<?= sm_install_url(2) ?>">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label">Host</label>
                        <input class="form-control" name="db_host" value="<?= htmlspecialchars($db['host'] ?? '127.0.0.1') ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Port</label>
                        <input class="form-control" name="db_port" value="<?= htmlspecialchars($db['port'] ?? '3306') ?>"></div>
                    <div class="col-md-12"><label class="form-label">Database name</label>
                        <input class="form-control" name="db_name" value="<?= htmlspecialchars($db['name'] ?? '') ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Username</label>
                        <input class="form-control" name="db_user" value="<?= htmlspecialchars($db['user'] ?? '') ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Password</label>
                        <input class="form-control" type="password" name="db_pass" value="<?= htmlspecialchars($db['pass'] ?? '') ?>"></div>
                </div>
                <div class="mt-4 d-flex justify-content-between">
                    <button class="btn btn-outline-secondary" name="action" value="test_db"><i class="bi bi-plug"></i> Test Connection</button>
                    <button class="btn btn-primary" name="action" value="save_db">Continue <i class="bi bi-arrow-right"></i></button>
                </div>
                <p class="text-muted small mt-3">The database must already exist and be empty. The installer will create all tables.</p>
            </form>

        <?php elseif ($step === 3): ?>
            <h4 class="mb-3">Step 3 — Create Tables & Demo Data</h4>
            <p>The installer will now create all required tables. You can also load demo data (categories for keychains/t-shirts/shoes, sample products, coupons and pages) to see the store working immediately.</p>
            <form method="post" action="<?= sm_install_url(3) ?>">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="demo" id="demo" value="1" checked>
                    <label class="form-check-label" for="demo">Install demo data (recommended for a first run)</label>
                </div>
                <div class="d-flex justify-content-between">
                    <a class="btn btn-outline-secondary" href="<?= sm_install_url(2) ?>"><i class="bi bi-arrow-left"></i> Back</a>
                    <button class="btn btn-primary" name="action" value="run_schema"><i class="bi bi-database-add"></i> Create Tables</button>
                </div>
            </form>

        <?php elseif ($step === 4): ?>
            <h4 class="mb-3">Step 4 — Create Super Admin</h4>
            <form method="post" action="<?= sm_install_url(4) ?>">
                <div class="row g-3">
                    <div class="col-md-12"><label class="form-label">Full name</label>
                        <input class="form-control" name="admin_name" required></div>
                    <div class="col-md-12"><label class="form-label">Email</label>
                        <input class="form-control" type="email" name="admin_email" required></div>
                    <div class="col-md-12"><label class="form-label">Password (min 6 chars)</label>
                        <input class="form-control" type="password" name="admin_pass" minlength="6" required></div>
                </div>
                <div class="mt-4 d-flex justify-content-end">
                    <button class="btn btn-primary" name="action" value="create_admin">Create Admin <i class="bi bi-arrow-right"></i></button>
                </div>
            </form>

        <?php elseif ($step === 5): ?>
            <h4 class="mb-3">Step 5 — Generate Configuration</h4>
            <p>The installer will now generate <code>config/config.php</code> and <code>.env</code> automatically (including a secure random <code>APP_KEY</code> used to encrypt sensitive settings). No manual editing needed.</p>
            <form method="post" action="<?= sm_install_url(5) ?>">
                <div class="d-flex justify-content-end">
                    <button class="btn btn-primary" name="action" value="write_config"><i class="bi bi-file-earmark-code"></i> Generate & Continue</button>
                </div>
            </form>

        <?php elseif ($step === 6): ?>
            <?php if (isset($_GET['done'])): ?>
                <div class="text-center py-4">
                    <div style="font-size:3rem" class="text-success"><i class="bi bi-check-circle-fill"></i></div>
                    <h4 class="mt-2">Installation Complete!</h4>
                    <p class="text-muted">The installer is now locked (<code>installed.lock</code> created). For extra safety you may delete the <code>/public/install</code> folder.</p>
                    <div class="d-flex gap-2 justify-content-center mt-4">
                        <a class="btn btn-primary" href="<?= sm_base_url() ?>"><i class="bi bi-shop"></i> Visit Store</a>
                        <a class="btn btn-outline-primary" href="<?= sm_base_url() ?>/admin/login"><i class="bi bi-shield-lock"></i> Admin Login</a>
                    </div>
                </div>
            <?php else: ?>
                <h4 class="mb-3">Step 6 — Finish & Lock</h4>
                <p>Everything is ready. Click below to finalise the installation. This creates <code>installed.lock</code> so the installer can never be run again by mistake.</p>
                <form method="post" action="<?= sm_install_url(6) ?>">
                    <div class="d-flex justify-content-end">
                        <button class="btn btn-success" name="action" value="finish"><i class="bi bi-lock"></i> Complete Installation</button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
