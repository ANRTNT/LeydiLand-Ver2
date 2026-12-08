<?php
/**
 * Common Helpers for LeydiLand (لیدیلند)
 */

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $str, ?string $encoding = 'UTF-8'): string
    {
        return strtolower($str);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $str, ?string $encoding = 'UTF-8'): int
    {
        $len = function_exists('iconv_strlen') ? @iconv_strlen($str, $encoding ?: 'UTF-8') : false;
        return $len !== false ? $len : strlen($str);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $str, int $start, ?int $length = null, ?string $encoding = 'UTF-8'): string
    {
        if (function_exists('iconv_substr')) {
            $res = $length === null
                ? @iconv_substr($str, $start, iconv_strlen($str, $encoding ?: 'UTF-8'), $encoding ?: 'UTF-8')
                : @iconv_substr($str, $start, $length, $encoding ?: 'UTF-8');
            if ($res !== false) {
                return $res;
            }
        }
        return $length === null ? substr($str, $start) : substr($str, $start, $length);
    }
}

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function toEnglishDigits(string $input): string
{
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    return str_replace($arabic, $english, str_replace($persian, $english, $input));
}

function toPersianDigits($input): string
{
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return str_replace($english, $persian, (string)$input);
}

function formatPrice(int $toman): string
{
    return toPersianDigits(number_format($toman)) . ' تومان';
}

function normalizeMobile(string $mobile): string
{
    $m = preg_replace('/\D+/', '', toEnglishDigits(trim($mobile)));
    if (str_starts_with($m, '989') && strlen($m) === 12) {
        $m = '0' . substr($m, 2);
    } elseif (str_starts_with($m, '9') && strlen($m) === 10) {
        $m = '0' . $m;
    }
    return $m;
}

function isValidIranMobile(string $mobile): bool
{
    return (bool)preg_match('/^09\d{9}$/', $mobile);
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $text = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', $text);
    $text = preg_replace('/[\s-]+/u', '-', $text);
    return trim($text, '-') ?: ('item-' . substr(md5((string)microtime(true)), 0, 6));
}

function url(string $path = '/'): string
{
    if ($path === '' || $path === '/') {
        return '/';
    }
    return '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $db = Database::getInstance();
    $user = $db->find('users', (int)$_SESSION['user_id']);
    return $user ?: null;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function orderStatusLabel(string $status): array
{
    return match ($status) {
        'pending'    => ['label' => 'در انتظار تایید', 'class' => 'badge-neutral'],
        'processing' => ['label' => 'در حال آماده‌سازی', 'class' => 'badge-dark'],
        'shipped'    => ['label' => 'ارسال شده', 'class' => 'badge-info'],
        'delivered'  => ['label' => 'تحویل داده شده', 'class' => 'badge-success'],
        'cancelled'  => ['label' => 'لغو شده', 'class' => 'badge-danger'],
        default      => ['label' => $status, 'class' => 'badge-neutral'],
    };
}

function getShippingOptions(Database $db): array
{
    return [
        'post' => [
            'key'   => 'post',
            'title' => 'ارسال با پست پیشتاز',
            'desc'  => 'سراسر ایران • تحویل ۲ تا ۵ روز کاری',
            'cost'  => (int)$db->getSetting('shipping_post_cost', '65000'),
        ],
        'tipax' => [
            'key'   => 'tipax',
            'title' => 'ارسال با تیپاکس',
            'desc'  => 'ارسال سریع بین‌شهری • تحویل ۱ تا ۳ روز کاری',
            'cost'  => (int)$db->getSetting('shipping_tipax_cost', '95000'),
        ],
        'intracity' => [
            'key'   => 'intracity',
            'title' => 'ارسال داخل شهری (پیک)',
            'desc'  => 'ویژه شهر ساری (استان مازندران، کد پستی ۴۸۱۱ تا ۴۸۱۹)',
            'cost'  => (int)$db->getSetting('shipping_intracity_cost', '80000'),
        ],
    ];
}

function getCategoryTree(Database $db, bool $activeOnly = true): array
{
    $cats = $db->all('categories', 'sort_order', 'ASC');
    if ($activeOnly) {
        $cats = array_values(array_filter($cats, fn($c) => (int)($c['is_active'] ?? 1) === 1));
    }
    $byId = [];
    foreach ($cats as $c) {
        $c['children'] = [];
        $byId[(int)$c['id']] = $c;
    }
    $tree = [];
    foreach ($byId as $id => $c) {
        $pid = !empty($c['parent_id']) ? (int)$c['parent_id'] : null;
        if ($pid && isset($byId[$pid])) {
            $byId[$pid]['children'][] = &$byId[$id];
        } else {
            $tree[] = &$byId[$id];
        }
    }
    unset($c);
    return $tree;
}

function getCategoryAndDescendantIds(Database $db, int $categoryId): array
{
    $cats = $db->all('categories', 'id', 'ASC');
    $ids = [$categoryId];
    $added = true;
    while ($added) {
        $added = false;
        foreach ($cats as $c) {
            if (!empty($c['parent_id']) && in_array((int)$c['parent_id'], $ids, true) && !in_array((int)$c['id'], $ids, true)) {
                $ids[] = (int)$c['id'];
                $added = true;
            }
        }
    }
    return $ids;
}

function parseProductSizes(array $product): array
{
    if (!empty($product['sizes_json'])) {
        $decoded = is_array($product['sizes_json'])
            ? $product['sizes_json']
            : json_decode((string)$product['sizes_json'], true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

function parseProductSizeGuide(array $product): array
{
    $default = [
        'headers' => ['دور سینه', 'دور کمر', 'دور باسن'],
        'rows' => [
            ['size' => 'S',  'vals' => ['۸۲–۸۸', '۶۴–۷۰', '۸۸–۹۴']],
            ['size' => 'M',  'vals' => ['۸۸–۹۴', '۷۰–۷۶', '۹۴–۱۰۰']],
            ['size' => 'L',  'vals' => ['۹۴–۱۰۰', '۷۶–۸۲', '۱۰۰–۱۰۶']],
            ['size' => 'XL', 'vals' => ['۱۰۰–۱۰۶', '۸۲–۸۸', '۱۰۶–۱۱۲']],
        ],
    ];
    if (empty($product['size_guide_json'])) {
        return $default;
    }
    $decoded = is_array($product['size_guide_json'])
        ? $product['size_guide_json']
        : json_decode((string)$product['size_guide_json'], true);
    if (!is_array($decoded) || empty($decoded['rows']) || !is_array($decoded['rows'])) {
        return $default;
    }
    $headers = array_values(array_slice(array_pad((array)($decoded['headers'] ?? $default['headers']), 3, ''), 0, 3));
    return [
        'headers' => $headers,
        'rows'    => $decoded['rows'],
    ];
}

function getProductTabTexts(array $product): array
{
    $rawFeatures = trim((string)($product['features_text'] ?? ''));
    $featuresList = $rawFeatures !== ''
        ? array_values(array_filter(array_map('trim', preg_split('/\R/u', $rawFeatures) ?: []), fn($l) => $l !== ''))
        : [
            'جنس پارچه: ' . ($product['fabric'] ?: 'پنبه و الیاف ورزشی تنفس‌پذیر'),
            'مناسب برای تمرینات ورزشی، پیلاتس و استایل روزمره',
            'دوخت مقاوم با ثبات فرم پس از شستشو',
            'امکان افزودن یادداشت اختصاصی سفارش زیر سبد خرید',
        ];

    $care = trim((string)($product['care_text'] ?? ''));
    if ($care === '') {
        $care = 'شستشو با آب سرد (حداکثر ۳۰ درجه) و شوینده ملایم. از سفیدکننده و خشک‌کن حرارتی استفاده نشود تا کشسانی و کیفیت بافت حفظ شود.';
    }

    return [
        'features' => $featuresList,
        'care'     => $care,
    ];
}

function parseProductColors(array $product): array
{
    if (!empty($product['colors_json'])) {
        $decoded = is_array($product['colors_json'])
            ? $product['colors_json']
            : json_decode((string)$product['colors_json'], true);
        if (is_array($decoded) && $decoded) {
            return array_values(array_filter(array_map('trim', $decoded)));
        }
    }
    $raw = trim((string)($product['color_fa'] ?? ''));
    if ($raw === '') {
        return ['مشکی'];
    }
    $parts = preg_split('/[,،]+/u', $raw) ?: [];
    $parts = array_values(array_filter(array_map('trim', $parts)));
    return $parts ?: ['مشکی'];
}

function getColorSwatchHex(string $colorName): string
{
    $c = normalizePersianText($colorName);
    return match (true) {
        str_contains($c, 'سفید') || str_contains($c, 'شیری') => '#FFFFFF',
        str_contains($c, 'کرم') || str_contains($c, 'استخوانی') || str_contains($c, 'بژ') => '#EAE3D2',
        str_contains($c, 'ذغالی') || str_contains($c, 'نوک مدادی') => '#27272A',
        str_contains($c, 'طوسی روشن') => '#D4D4D8',
        str_contains($c, 'طوسی') || str_contains($c, 'خاکستری') || str_contains($c, 'ملانژ') => '#71717A',
        str_contains($c, 'سرمه') => '#1E293B',
        str_contains($c, 'قهوه') || str_contains($c, 'نسکافه') => '#6B4F3B',
        str_contains($c, 'سبز') || str_contains($c, 'زیتونی') => '#3F6212',
        str_contains($c, 'آبی') => '#2563EB',
        str_contains($c, 'صورتی') => '#EC4899',
        str_contains($c, 'قرمز') || str_contains($c, 'زرشکی') => '#991B1B',
        default => '#111111',
    };
}

function parseProductGallery(array $product): array
{
    $images = [];
    if (!empty($product['main_image'])) {
        $images[] = $product['main_image'];
    }
    if (!empty($product['gallery_json'])) {
        $decoded = is_array($product['gallery_json'])
            ? $product['gallery_json']
            : json_decode((string)$product['gallery_json'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $img) {
                if ($img && !in_array($img, $images, true)) {
                    $images[] = $img;
                }
            }
        }
    }
    return $images;
}

function calculateTotalStockFromSizes(array $sizes, int $fallbackStock = 0): int
{
    if (!$sizes) {
        return max(0, $fallbackStock);
    }
    $sum = 0;
    foreach ($sizes as $qty) {
        $sum += max(0, (int)$qty);
    }
    return $sum;
}

function formatGregorianToSimpleJalali(?string $datetime): string
{
    if (!$datetime) return '-';
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    return toPersianDigits(date('Y/m/d H:i', $ts));
}

function normalizePersianText(string $str): string
{
    $str = str_replace(['ي', 'ك', '‌'], ['ی', 'ک', ' '], trim($str));
    return preg_replace('/\s+/u', ' ', $str);
}

/**
 * پیک شهری فقط برای استان مازندران، شهر ساری و کد پستی بین 4811xxxxxx تا 4819xxxxxx فعال است.
 */
function isEligibleForSariCourier(string $province, string $city, string $postalCode): bool
{
    $prov = normalizePersianText($province);
    $ct   = normalizePersianText($city);
    $zip  = preg_replace('/\D+/', '', toEnglishDigits($postalCode));

    $provOk = str_contains($prov, 'مازندران');
    $cityOk = ($ct === 'ساری' || str_contains($ct, 'ساری'));
    $zipOk  = (bool)preg_match('/^481[1-9]\d{6}$/', $zip);

    return $provOk && $cityOk && $zipOk;
}

/**
 * محاسبه قیمت موثر محصول با در نظر گرفتن تخفیف ساعتی، روزی و تاریخی
 */
function getEffectiveProductPricing(array $product): array
{
    $price = (int)($product['price'] ?? 0);
    $disc  = !empty($product['discount_price']) ? (int)$product['discount_price'] : null;

    if ($disc === null || $disc <= 0 || $disc >= $price) {
        return [
            'price' => $price,
            'effective_price' => $price,
            'has_discount' => false,
            'discount_percent' => 0,
            'discount_end_at' => null,
            'discount_end_ts' => null,
        ];
    }

    $now = time();
    $startAt = !empty($product['discount_start_at']) ? strtotime((string)$product['discount_start_at']) : null;
    $endAt   = !empty($product['discount_end_at']) ? strtotime((string)$product['discount_end_at']) : null;

    if ($startAt && $startAt > $now) {
        return [
            'price' => $price,
            'effective_price' => $price,
            'has_discount' => false,
            'discount_percent' => 0,
            'discount_end_at' => null,
            'discount_end_ts' => null,
        ];
    }

    if ($endAt && $endAt <= $now) {
        return [
            'price' => $price,
            'effective_price' => $price,
            'has_discount' => false,
            'discount_percent' => 0,
            'discount_end_at' => null,
            'discount_end_ts' => null,
        ];
    }

    $percent = $price > 0 ? (int)round((($price - $disc) / $price) * 100) : 0;

    return [
        'price' => $price,
        'effective_price' => $disc,
        'has_discount' => true,
        'discount_percent' => $percent,
        'discount_end_at' => $endAt ? date('Y-m-d H:i:s', $endAt) : null,
        'discount_end_ts' => $endAt ?: null,
    ];
}

function getWishlistIds(?array $user = null): array
{
    $sessionList = $_SESSION['wishlist'] ?? [];
    if (!is_array($sessionList)) $sessionList = [];
    if ($user && !empty($user['wishlist_json'])) {
        $dbList = is_array($user['wishlist_json']) ? $user['wishlist_json'] : json_decode((string)$user['wishlist_json'], true);
        if (is_array($dbList)) {
            return array_values(array_unique(array_map('intval', array_merge($dbList, $sessionList))));
        }
    }
    return array_values(array_unique(array_map('intval', $sessionList)));
}
