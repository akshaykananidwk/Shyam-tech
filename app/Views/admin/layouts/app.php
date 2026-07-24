<?php
/**
 * Admin master layout. Expects $content, $title, $flash.
 * @var string $content
 */
use App\Core\Auth;

$admin = Auth::adminUser();
$role = Auth::adminRole();
$uri = $_SERVER['REQUEST_URI'] ?? '';
$active = static fn(string $path): string => str_starts_with($uri, $path) ? 'active' : '';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Admin') ?> — <?= e(setting('site_name', 'S.M.')) ?> Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(asset('css/admin.css')) ?>" rel="stylesheet">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
</head>
<body class="admin-body">
<div class="admin-wrap">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="brand p-3"><a href="<?= e(base_url('/admin')) ?>"><?= e(setting('site_name', 'S.M.')) ?> <small>Admin</small></a></div>
        <nav class="nav flex-column px-2">
            <a class="nav-link <?= $active('/admin/dashboard') ?><?= $uri === '/admin' ? ' active' : '' ?>" href="<?= e(base_url('/admin/dashboard')) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link <?= $active('/admin/products') ?>" href="<?= e(base_url('/admin/products')) ?>"><i class="bi bi-box-seam"></i> Products</a>
            <a class="nav-link <?= $active('/admin/categories') ?>" href="<?= e(base_url('/admin/categories')) ?>"><i class="bi bi-diagram-3"></i> Categories</a>
            <a class="nav-link <?= $active('/admin/orders') ?>" href="<?= e(base_url('/admin/orders')) ?>"><i class="bi bi-receipt"></i> Orders</a>
            <a class="nav-link <?= $active('/admin/coupons') ?>" href="<?= e(base_url('/admin/coupons')) ?>"><i class="bi bi-ticket-perforated"></i> Coupons</a>
            <a class="nav-link <?= $active('/admin/banners') ?>" href="<?= e(base_url('/admin/banners')) ?>"><i class="bi bi-images"></i> Banners</a>
            <a class="nav-link <?= $active('/admin/reviews') ?>" href="<?= e(base_url('/admin/reviews')) ?>"><i class="bi bi-star"></i> Reviews</a>
            <a class="nav-link <?= $active('/admin/customers') ?>" href="<?= e(base_url('/admin/customers')) ?>"><i class="bi bi-people"></i> Customers</a>
            <a class="nav-link <?= $active('/admin/reports') ?>" href="<?= e(base_url('/admin/reports')) ?>"><i class="bi bi-graph-up"></i> Reports</a>
            <?php if (in_array($role, ['super_admin', 'manager'], true)): ?>
                <a class="nav-link <?= $active('/admin/settings') ?>" href="<?= e(base_url('/admin/settings')) ?>"><i class="bi bi-gear"></i> Settings</a>
                <a class="nav-link <?= $active('/admin/admins') ?>" href="<?= e(base_url('/admin/admins')) ?>"><i class="bi bi-shield-lock"></i> Admin Users</a>
                <a class="nav-link <?= $active('/admin/demo') ?>" href="<?= e(base_url('/admin/demo')) ?>"><i class="bi bi-database-fill-add"></i> Demo Data</a>
                <a class="nav-link <?= $active('/admin/system-update') ?>" href="<?= e(base_url('/admin/system-update')) ?>"><i class="bi bi-cloud-arrow-down"></i> System Update</a>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar d-flex align-items-center justify-content-between px-3">
            <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
            <h1 class="h5 mb-0"><?= e($title ?? 'Dashboard') ?></h1>
            <div class="dropdown">
                <a class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" href="#">
                    <i class="bi bi-person-circle"></i> <?= e($admin['name'] ?? 'Admin') ?> <span class="badge bg-secondary"><?= e(\App\Models\AdminUser::ROLES[$role] ?? $role) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" target="_blank" href="<?= e(base_url('/')) ?>">View Store</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="post" action="<?= e(base_url('/admin/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item">Logout</button></form></li>
                </ul>
            </div>
        </header>

        <?php $flash = $flash ?? []; foreach ($flash as $type => $messages): foreach ($messages as $msg): ?>
            <div class="px-3 pt-3">
                <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'success' ? 'success' : 'info') ?> alert-dismissible fade show mb-0">
                    <?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        <?php endforeach; endforeach; ?>

        <main class="admin-content p-3"><?= $content ?></main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
