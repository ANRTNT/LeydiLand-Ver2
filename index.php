<?php
/**
 * LeydiLand (لیدیلند) Front Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$cookieSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $cookieSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Helpers.php';
require_once __DIR__ . '/core/SmsService.php';
require_once __DIR__ . '/core/Seeder.php';

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/StoreController.php';
require_once __DIR__ . '/controllers/AdminController.php';

$db = Database::getInstance();
Seeder::ensureSeeded($db);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriPath = '/' . trim($uriPath, '/');
if ($uriPath === '//') $uriPath = '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Serve static files cleanly if invoked via php -S with router
if ($uriPath !== '/' && preg_match('#^/assets/#', $uriPath) && is_file(__DIR__ . $uriPath)) {
    return false;
}

$store = new StoreController($db);
$auth  = new AuthController($db);
$admin = new AdminController($db);

// SEO Sitemap
if ($uriPath === '/sitemap.xml') {
    $store->sitemap();
}

// Storefront Routes
if ($uriPath === '/' && $method === 'GET') {
    $store->home();
} elseif ($uriPath === '/about' && $method === 'GET') {
    $store->about();
} elseif ($uriPath === '/shop' && $method === 'GET') {
    $store->catalog();
} elseif (preg_match('#^/category/([^/]+)$#', $uriPath, $m) && $method === 'GET') {
    $store->catalog(urldecode($m[1]));
} elseif (preg_match('#^/product/([^/]+)$#', $uriPath, $m) && $method === 'GET') {
    $store->productDetail(urldecode($m[1]));
} elseif ($uriPath === '/cart' && $method === 'GET') {
    $store->cartPage();
} elseif ($uriPath === '/checkout' && $method === 'GET') {
    $store->checkoutPage();
} elseif ($uriPath === '/checkout' && $method === 'POST') {
    $store->placeOrder();
} elseif ($uriPath === '/account' && $method === 'GET') {
    $store->accountPage();
} elseif ($uriPath === '/account/update' && $method === 'POST') {
    $store->updateProfile();
}
// Auth Routes
elseif ($uriPath === '/login' && $method === 'GET') {
    $auth->loginPage();
} elseif ($uriPath === '/logout') {
    $auth->logout();
} elseif ($uriPath === '/api/auth/send-otp' && $method === 'POST') {
    $auth->sendOtp();
} elseif ($uriPath === '/api/auth/verify-otp' && $method === 'POST') {
    $auth->verifyOtp();
} elseif ($uriPath === '/api/auth/complete-profile' && $method === 'POST') {
    $auth->completeProfile();
}
// Store API Routes
elseif ($uriPath === '/api/search' && $method === 'GET') {
    $store->liveSearch();
} elseif ($uriPath === '/api/cart' && $method === 'GET') {
    $store->cartApiGet();
} elseif ($uriPath === '/api/cart/add' && $method === 'POST') {
    $store->cartAdd();
} elseif ($uriPath === '/api/cart/update' && $method === 'POST') {
    $store->cartUpdate();
} elseif ($uriPath === '/api/cart/note' && $method === 'POST') {
    $store->cartSaveNote();
} elseif ($uriPath === '/api/wishlist/toggle' && $method === 'POST') {
    $store->toggleWishlist();
}
// Admin Routes
elseif ($uriPath === '/admin/login' && $method === 'GET') {
    $auth->adminLoginPage();
} elseif ($uriPath === '/admin/login' && $method === 'POST') {
    $auth->adminLoginSubmit();
} elseif ($uriPath === '/admin' && $method === 'GET') {
    $admin->dashboard();
} elseif ($uriPath === '/admin/products' && $method === 'GET') {
    $admin->products();
} elseif ($uriPath === '/admin/products/new' && $method === 'GET') {
    $admin->productForm(null);
} elseif (preg_match('#^/admin/products/edit/(\d+)$#', $uriPath, $m) && $method === 'GET') {
    $admin->productForm((int)$m[1]);
} elseif ($uriPath === '/admin/products/save' && $method === 'POST') {
    $admin->productSave();
} elseif (preg_match('#^/admin/products/delete/(\d+)$#', $uriPath, $m) && $method === 'POST') {
    $admin->productDelete((int)$m[1]);
} elseif ($uriPath === '/admin/categories' && $method === 'GET') {
    $admin->categories();
} elseif ($uriPath === '/admin/categories/save' && $method === 'POST') {
    $admin->categorySave();
} elseif (preg_match('#^/admin/categories/delete/(\d+)$#', $uriPath, $m) && $method === 'POST') {
    $admin->categoryDelete((int)$m[1]);
} elseif ($uriPath === '/admin/orders' && $method === 'GET') {
    $admin->orders();
} elseif ($uriPath === '/admin/orders/status' && $method === 'POST') {
    $admin->orderUpdateStatus();
} elseif ($uriPath === '/admin/notifications' && $method === 'GET') {
    $admin->notifications();
} elseif ($uriPath === '/admin/notifications/read-all' && $method === 'POST') {
    $admin->notificationsReadAll();
} elseif ($uriPath === '/admin/settings' && $method === 'GET') {
    $admin->settings();
} elseif ($uriPath === '/admin/settings/save' && $method === 'POST') {
    $admin->settingsSave();
} else {
    http_response_code(404);
    $pageTitle = 'صفحه یافت نشد | لیدیلند۸۶۶ LeydiLand866';
    require BASE_PATH . '/views/layouts/header.php';
    echo '<section class="container section-pad text-center"><h1>۴۰۴ — صفحه مورد نظر پیدا نشد</h1><p class="muted mt-2">نشانی وارد شده وجود ندارد.</p><a href="/" class="btn btn-dark mt-3">بازگشت به صفحه اصلی</a></section>';
    require BASE_PATH . '/views/layouts/footer.php';
}
