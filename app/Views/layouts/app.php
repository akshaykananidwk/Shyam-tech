<?php
/**
 * Storefront master layout. Expects $content (rendered view), $title, $flash.
 * @var string $content
 */
use App\Models\Category;
use App\Models\Cart;
use App\Core\Auth;

$menuCategories = (new Category())->roots();
$siteName = (string) setting('site_name', 'S.M.');
$logo = (string) setting('logo', '');
$cartCount = Cart::count();
$whatsapp = (string) setting('whatsapp_number', '');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $siteName) ?></title>
    <meta name="description" content="<?= e(setting('site_tagline', '')) ?>">
    <?php $fav = setting('favicon', ''); if ($fav): ?>
        <link rel="icon" href="<?= e(upload_url($fav)) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
</head>
<body>
<header class="site-header sticky-top">
    <div class="topbar text-center small py-1">
        <?= e(setting('site_tagline', 'Keychains • T-Shirts • Shoes')) ?> &nbsp;|&nbsp; Call: <?= e(setting('contact_phone', '')) ?>
    </div>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= e(base_url('/')) ?>">
                <?php if ($logo): ?><img src="<?= e(upload_url($logo)) ?>" alt="<?= e($siteName) ?>" height="36"><?php else: ?><span class="brand-mark"><?= e($siteName) ?></span><?php endif; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="nav">
                <form class="d-flex mx-lg-auto my-2 my-lg-0 search-box position-relative" action="<?= e(base_url('/search')) ?>" method="get" role="search">
                    <input class="form-control" type="search" name="q" id="searchInput" placeholder="Search keychains, t-shirts, shoes…" autocomplete="off" value="<?= e($request->str('q') ?? '') ?>">
                    <button class="btn btn-search" type="submit"><i class="bi bi-search"></i></button>
                    <div id="searchSuggest" class="search-suggest"></div>
                </form>
                <ul class="navbar-nav align-items-lg-center">
                    <?php foreach ($menuCategories as $cat): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('/category/' . $cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
                    <?php endforeach; ?>
                    <li class="nav-item"><a class="nav-link position-relative" href="<?= e(base_url('/wishlist')) ?>"><i class="bi bi-heart"></i></a></li>
                    <li class="nav-item"><a class="nav-link position-relative" href="<?= e(base_url('/cart')) ?>"><i class="bi bi-cart3"></i><span class="cart-badge badge rounded-pill bg-danger" id="cartCount"<?= $cartCount ? '' : ' hidden' ?>><?= (int) $cartCount ?></span></a></li>
                    <?php if (Auth::check()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"><i class="bi bi-person-circle"></i></a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= e(base_url('/account')) ?>">My Account</a></li>
                                <li><a class="dropdown-item" href="<?= e(base_url('/account/orders')) ?>">My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= e(base_url('/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item" type="submit">Logout</button></form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('/login')) ?>">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<?php $flash = $flash ?? []; foreach ($flash as $type => $messages): ?>
    <?php foreach ($messages as $msg): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'success' ? 'success' : 'info') ?> alert-dismissible fade show" role="alert">
                <?= e($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<main class="py-4"><?= $content ?></main>

<footer class="site-footer mt-5 pt-5 pb-4">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4">
                <h5 class="fw-bold"><?= e($siteName) ?></h5>
                <p class="small text-muted"><?= e(setting('site_tagline', '')) ?></p>
                <p class="small mb-1"><i class="bi bi-geo-alt"></i> <?= e(setting('address', '')) ?></p>
                <p class="small mb-1"><i class="bi bi-telephone"></i> <?= e(setting('contact_phone', '')) ?></p>
                <p class="small"><i class="bi bi-envelope"></i> <?= e(setting('contact_email', '')) ?></p>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="fw-bold">Shop</h6>
                <ul class="list-unstyled small">
                    <?php foreach ($menuCategories as $cat): ?>
                        <li><a href="<?= e(base_url('/category/' . $cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="fw-bold">Help</h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= e(base_url('/page/about')) ?>">About Us</a></li>
                    <li><a href="<?= e(base_url('/page/contact')) ?>">Contact</a></li>
                    <li><a href="<?= e(base_url('/page/shipping-returns')) ?>">Shipping & Returns</a></li>
                    <li><a href="<?= e(base_url('/page/privacy-policy')) ?>">Privacy Policy</a></li>
                    <li><a href="<?= e(base_url('/track')) ?>">Track Order</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="fw-bold">Need help ordering?</h6>
                <?php if ($whatsapp): ?>
                    <a class="btn btn-success btn-sm" target="_blank" rel="noopener" href="https://wa.me/<?= e($whatsapp) ?>"><i class="bi bi-whatsapp"></i> Order on WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
        <hr>
        <p class="text-center small mb-0">&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
    </div>
</footer>

<a class="whatsapp-float" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" title="Chat on WhatsApp"<?= $whatsapp ? '' : ' hidden' ?>><i class="bi bi-whatsapp"></i></a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
