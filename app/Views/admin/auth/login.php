<?php
/**
 * Admin login — standalone full HTML page.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — <?= e(setting('site_name', 'S.M.')) ?> Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: #f4f6fb; }
        .login-card { width: 100%; max-width: 400px; border: 1px solid #e8ecf3; border-radius: 16px; }
        .login-brand { color: #4361ee; font-weight: 800; }
    </style>
</head>
<body>
<div class="login-card card shadow-sm p-4 bg-white">
    <div class="text-center mb-4">
        <div class="login-brand h3 mb-1"><?= e(setting('site_name', 'S.M.')) ?></div>
        <div class="text-muted small">Admin Panel</div>
    </div>

    <?php $flash = $flash ?? []; foreach ($flash as $type => $messages): foreach ($messages as $msg): ?>
        <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'success' ? 'success' : 'info') ?> py-2">
            <?= e($msg) ?>
        </div>
    <?php endforeach; endforeach; ?>

    <form method="post" action="<?= e(base_url('/admin/login')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100" style="background:#4361ee;border-color:#4361ee;">Sign in</button>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
