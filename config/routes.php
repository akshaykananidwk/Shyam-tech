<?php
/**
 * Route definitions. $router is provided by public/index.php.
 * Handlers are [Controller::class, 'method']. Middleware guards run first.
 *
 * @var \App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Controllers\SearchController;
use App\Controllers\CartController;
use App\Controllers\WishlistController;
use App\Controllers\CheckoutController;
use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\PageController;
use App\Controllers\Admin\AuthController as AdminAuth;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ProductController as AdminProduct;
use App\Controllers\Admin\CategoryController as AdminCategory;
use App\Controllers\Admin\OrderController as AdminOrder;
use App\Controllers\Admin\CouponController as AdminCoupon;
use App\Controllers\Admin\BannerController as AdminBanner;
use App\Controllers\Admin\CustomerController as AdminCustomer;
use App\Controllers\Admin\ReviewController as AdminReview;
use App\Controllers\Admin\SettingController as AdminSetting;
use App\Controllers\Admin\ReportController as AdminReport;
use App\Controllers\Admin\SystemUpdateController;
use App\Controllers\Admin\DemoController;

// ---------------------------------------------------------------- Storefront
$router->get('/', [HomeController::class, 'index']);
$router->get('/search', [SearchController::class, 'index']);
$router->get('/search/suggest', [SearchController::class, 'suggest']);
$router->get('/category/{slug}', [CategoryController::class, 'show']);
$router->get('/product/{slug}', [ProductController::class, 'show']);
$router->post('/product/{slug}/review', [ProductController::class, 'review']);
$router->get('/page/{slug}', [PageController::class, 'show']);

// Cart (AJAX + page)
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);
$router->get('/cart/count', [CartController::class, 'count']);

// Wishlist
$router->get('/wishlist', [WishlistController::class, 'index'], ['auth']);
$router->post('/wishlist/toggle', [WishlistController::class, 'toggle'], ['auth']);

// Checkout
$router->get('/checkout', [CheckoutController::class, 'index']);
$router->post('/checkout/coupon', [CheckoutController::class, 'applyCoupon']);
$router->post('/checkout/place', [CheckoutController::class, 'place']);
$router->post('/checkout/razorpay/verify', [CheckoutController::class, 'verifyRazorpay']);
$router->get('/order/success/{number}', [CheckoutController::class, 'success']);
$router->get('/track', [CheckoutController::class, 'trackForm']);
$router->post('/track', [CheckoutController::class, 'track']);
$router->get('/order/{number}/invoice', [CheckoutController::class, 'invoice']);

// Auth
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/otp/verify', [AuthController::class, 'verifyOtp']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'sendReset'], ['guest']);
$router->get('/reset-password', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password', [AuthController::class, 'reset'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout']);

// Account
$router->get('/account', [AccountController::class, 'index'], ['auth']);
$router->get('/account/orders', [AccountController::class, 'orders'], ['auth']);
$router->get('/account/orders/{number}', [AccountController::class, 'orderDetail'], ['auth']);
$router->post('/account/profile', [AccountController::class, 'updateProfile'], ['auth']);
$router->get('/account/addresses', [AccountController::class, 'addresses'], ['auth']);
$router->post('/account/addresses', [AccountController::class, 'saveAddress'], ['auth']);
$router->post('/account/addresses/delete', [AccountController::class, 'deleteAddress'], ['auth']);

// -------------------------------------------------------------------- Admin
$router->get('/admin/login', [AdminAuth::class, 'showLogin']);
$router->post('/admin/login', [AdminAuth::class, 'login']);
$router->post('/admin/logout', [AdminAuth::class, 'logout']);

$router->get('/admin', [DashboardController::class, 'index'], ['admin']);
$router->get('/admin/dashboard', [DashboardController::class, 'index'], ['admin']);
$router->get('/admin/dashboard/chart', [DashboardController::class, 'chartData'], ['admin']);

// Products
$router->get('/admin/products', [AdminProduct::class, 'index'], ['admin']);
$router->get('/admin/products/create', [AdminProduct::class, 'create'], ['admin']);
$router->post('/admin/products/store', [AdminProduct::class, 'store'], ['admin']);
$router->get('/admin/products/{id}/edit', [AdminProduct::class, 'edit'], ['admin']);
$router->post('/admin/products/{id}/update', [AdminProduct::class, 'update'], ['admin']);
$router->post('/admin/products/{id}/delete', [AdminProduct::class, 'destroy'], ['role:manager']);
$router->post('/admin/products/{id}/variants', [AdminProduct::class, 'saveVariant'], ['admin']);
$router->post('/admin/products/variants/{vid}/delete', [AdminProduct::class, 'deleteVariant'], ['admin']);
$router->post('/admin/products/{id}/images', [AdminProduct::class, 'uploadImage'], ['admin']);
$router->post('/admin/products/images/{iid}/delete', [AdminProduct::class, 'deleteImage'], ['admin']);
$router->get('/admin/products/export', [AdminProduct::class, 'exportCsv'], ['admin']);
$router->post('/admin/products/import', [AdminProduct::class, 'importCsv'], ['admin']);

// Categories
$router->get('/admin/categories', [AdminCategory::class, 'index'], ['admin']);
$router->post('/admin/categories/store', [AdminCategory::class, 'store'], ['admin']);
$router->post('/admin/categories/{id}/update', [AdminCategory::class, 'update'], ['admin']);
$router->post('/admin/categories/{id}/delete', [AdminCategory::class, 'destroy'], ['role:manager']);

// Orders
$router->get('/admin/orders', [AdminOrder::class, 'index'], ['admin']);
$router->get('/admin/orders/{id}', [AdminOrder::class, 'show'], ['admin']);
$router->post('/admin/orders/{id}/status', [AdminOrder::class, 'updateStatus'], ['admin']);
$router->get('/admin/orders/{id}/invoice', [AdminOrder::class, 'invoice'], ['admin']);
$router->get('/admin/orders/{id}/label', [AdminOrder::class, 'shippingLabel'], ['admin']);

// Coupons / Banners / Customers / Reviews
$router->get('/admin/coupons', [AdminCoupon::class, 'index'], ['admin']);
$router->post('/admin/coupons/store', [AdminCoupon::class, 'store'], ['admin']);
$router->post('/admin/coupons/{id}/delete', [AdminCoupon::class, 'destroy'], ['admin']);
$router->get('/admin/banners', [AdminBanner::class, 'index'], ['admin']);
$router->post('/admin/banners/store', [AdminBanner::class, 'store'], ['admin']);
$router->post('/admin/banners/{id}/delete', [AdminBanner::class, 'destroy'], ['admin']);
$router->get('/admin/customers', [AdminCustomer::class, 'index'], ['admin']);
$router->get('/admin/reviews', [AdminReview::class, 'index'], ['admin']);
$router->post('/admin/reviews/{id}/approve', [AdminReview::class, 'approve'], ['admin']);
$router->post('/admin/reviews/{id}/delete', [AdminReview::class, 'destroy'], ['admin']);

// Reports
$router->get('/admin/reports', [AdminReport::class, 'index'], ['admin']);
$router->get('/admin/reports/export', [AdminReport::class, 'export'], ['admin']);

// Settings (super_admin + manager)
$router->get('/admin/settings', [AdminSetting::class, 'index'], ['role:manager']);
$router->post('/admin/settings', [AdminSetting::class, 'save'], ['role:manager']);
$router->get('/admin/admins', [AdminSetting::class, 'admins'], ['role:manager']);
$router->post('/admin/admins/store', [AdminSetting::class, 'storeAdmin'], ['role:manager']);
$router->post('/admin/admins/{id}/delete', [AdminSetting::class, 'deleteAdmin'], ['role:manager']);

// Demo data tools
$router->get('/admin/demo', [DemoController::class, 'index'], ['role:manager']);
$router->post('/admin/demo/seed', [DemoController::class, 'seed'], ['role:manager']);
$router->post('/admin/demo/clear', [DemoController::class, 'clear'], ['role:manager']);

// System Update (super_admin only enforced inside controller)
$router->get('/admin/system-update', [SystemUpdateController::class, 'index'], ['role:manager']);
$router->post('/admin/system-update/save-config', [SystemUpdateController::class, 'saveConfig'], ['role:manager']);
$router->post('/admin/system-update/check', [SystemUpdateController::class, 'check'], ['role:manager']);
$router->post('/admin/system-update/run', [SystemUpdateController::class, 'run'], ['role:manager']);
$router->get('/admin/system-update/progress', [SystemUpdateController::class, 'progress'], ['role:manager']);
$router->post('/admin/system-update/rollback', [SystemUpdateController::class, 'rollback'], ['role:manager']);
$router->get('/admin/system-update/backups', [SystemUpdateController::class, 'backups'], ['role:manager']);
