<?php
$dbInstance = Database::getInstance();
$navCategories = getCategoryTree($dbInstance, true);
$loggedUser = currentUser();
$cartCount = 0;
foreach (($_SESSION['cart'] ?? []) as $cItem) {
    $cartCount += max(0, (int)($cItem['qty'] ?? 0));
}
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$metaTitle = $pageTitle ?? 'لیدیلند۸۶۶ | LeydiLand866 — پوشاک ورزشی و روزمره زنانه';
$metaDesc = $pageDesc ?? 'فروشگاه آنلاین پوشاک اسپورت لیدیلند۸۶۶ (LeydiLand866): طراحی ساده، عملکرد بی‌مرز. خرید تیشرت، لگ، نیم‌تنه، ژاکت و ست باشگاهی.';
$metaKeywords = $pageKeywords ?? 'لیدیلند۸۶۶, لیدیلند, LeydiLand866, LeydiLand, پوشاک اسپورت, لباس ورزشی زنانه, فروشگاه آنلاین لباس اسپورت';
$canonicalUrl = BASE_URL . $currentPath;
$metaImage = $ogImage ?? (BASE_URL . '/assets/images/logo.jpg');
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ffffff">
  <title><?= e($metaTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="keywords" content="<?= e($metaKeywords) ?>">
  <meta name="robots" content="index, follow">
  <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
  <link rel="icon" type="image/jpeg" href="/assets/images/logo.jpg">

  <!-- Preload Self-Hosted Variable Fonts -->
  <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/vazirmatn-arabic.woff2" crossorigin>
  <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/estedad-arabic.woff2" crossorigin>

  <!-- Open Graph / Bilingual SEO -->
  <meta property="og:locale" content="fa_IR">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="لیدیلند۸۶۶ | LeydiLand866">
  <meta property="og:title" content="<?= e($metaTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:image" content="<?= e($metaImage) ?>">

  <link rel="stylesheet" href="/assets/css/style.css">

  <!-- Schema.org Organization & Bilingual Brand SEO -->
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'ClothingStore',
      'name' => 'لیدیلند۸۶۶',
      'alternateName' => ['LeydiLand866', 'لیدیلند', 'LeydiLand'],
      'url' => BASE_URL,
      'logo' => BASE_URL . '/assets/images/logo.jpg',
      'description' => $metaDesc,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  </script>

  <?php if (!empty($schemaProduct)): ?>
  <?php $spPrice = getEffectiveProductPricing($schemaProduct)['effective_price']; ?>
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Product',
      'name' => $schemaProduct['title_fa'] . ' | ' . ($schemaProduct['title_en'] ?? ''),
      'sku' => $schemaProduct['sku'],
      'image' => BASE_URL . $schemaProduct['main_image'],
      'description' => $schemaProduct['description'] ?? '',
      'brand' => ['@type' => 'Brand', 'name' => 'LeydiLand866 لیدیلند۸۶۶'],
      'offers' => [
          '@type' => 'Offer',
          'priceCurrency' => 'IRT',
          'price' => $spPrice,
          'availability' => (int)$schemaProduct['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
          'url' => BASE_URL . '/product/' . $schemaProduct['slug'],
      ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  </script>
  <?php endif; ?>
</head>
<body>

<a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

<div class="announcement-bar" role="region" aria-label="اطلاعیه ارسال">
  <p>ارسال سریع به سراسر ایران با پست و تیپاکس • پیک شهری ساری • <span class="en-font" translate="no">LeydiLand866</span></p>
</div>

<header class="site-header">
  <div class="container header-inner">
    <div class="header-right">
      <button type="button" class="icon-btn mobile-menu-btn" id="mobileMenuToggle" aria-label="باز کردن منو" aria-expanded="false" aria-controls="mobileNavPanel">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
          <line x1="4" y1="7" x2="20" y2="7" />
          <line x1="4" y1="12" x2="20" y2="12" />
          <line x1="4" y1="17" x2="20" y2="17" />
        </svg>
      </button>
      <a href="/" class="brand-logo" translate="no">
        <img src="/assets/images/logo.jpg" alt="لوگوی لیدیلند۸۶۶ LeydiLand866" class="brand-logo-img" width="40" height="40" />
        <span>leydiland866 <span class="brand-sub">لیدیلند۸۶۶</span></span>
      </a>
    </div>

    <nav class="main-nav" aria-label="منوی اصلی">
      <a href="/" class="nav-link <?= $currentPath === '/' ? 'is-active' : '' ?>">خانه</a>

      <div class="nav-dropdown">
        <a href="/shop" class="nav-link <?= (strpos($currentPath, '/shop') === 0 || strpos($currentPath, '/category') === 0) ? 'is-active' : '' ?>" data-dropdown-toggle aria-expanded="false">
          <span>دسته‌بندی‌ها</span>
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </a>
        <div class="mega-menu">
          <div class="pill-row" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)">
            <a href="/shop" class="pill is-active">همه محصولات</a>
            <a href="/shop?new=1" class="pill">جدیدترین‌های هفته</a>
            <a href="/shop?in_stock=1" class="pill">فقط کالاهای موجود</a>
          </div>
          <div class="mega-grid">
            <?php foreach ($navCategories as $cat): ?>
              <div>
                <a href="/category/<?= e($cat['slug']) ?>" class="mega-col-title"><?= e($cat['name_fa']) ?></a>
                <?php if (!empty($cat['children'])): ?>
                  <ul class="mega-col-list">
                    <?php foreach ($cat['children'] as $sub): ?>
                      <li><a href="/category/<?= e($sub['slug']) ?>"><?= e($sub['name_fa']) ?></a></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <a href="/about" class="nav-link <?= $currentPath === '/about' ? 'is-active' : '' ?>">درباره ما</a>
    </nav>

    <div class="header-actions">
      <div class="header-search-wrap">
        <form action="/shop" method="get" class="header-search-form" role="search">
          <input type="search" name="q" id="headerSearchInput" aria-label="جستجوی محصولات" placeholder="جستجو در لیدیلند۸۶۶…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
          <button type="submit" class="header-search-btn" aria-label="جستجو">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="8" />
              <path d="m21 21-4.3-4.3" />
            </svg>
          </button>
        </form>
        <div id="liveSearchDropdown" class="live-search-dropdown" aria-live="polite"></div>
      </div>

      <?php if ($loggedUser): ?>
        <div class="user-menu-wrap">
          <?php if (($loggedUser['role'] ?? '') === 'admin'): ?>
            <a href="/admin" class="user-trigger" data-dropdown-toggle aria-expanded="false" aria-label="پنل مدیریت">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
              <span class="user-label-text">پنل مدیریت</span>
            </a>
            <div class="user-menu-dropdown">
              <div class="user-menu-head">
                <strong><?= e($loggedUser['full_name'] ?: 'مدیر فروشگاه') ?></strong>
                <span dir="ltr"><?= e($loggedUser['mobile']) ?></span>
              </div>
              <a href="/admin">داشبورد مدیریت</a>
              <a href="/admin/products">محصولات و موجودی</a>
              <a href="/admin/orders">سفارش‌ها</a>
              <a href="/admin/notifications">پیام‌ها و هشدار SMS</a>
              <a href="/admin/settings">تنظیمات فروشگاه</a>
              <a href="/account#wishlist">علاقه‌مندی‌ها</a>
              <a href="/account">حساب کاربری</a>
              <a href="/logout" class="logout-link">خروج از حساب</a>
            </div>
          <?php else: ?>
            <a href="/account" class="user-trigger" data-dropdown-toggle aria-expanded="false" aria-label="حساب کاربری">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
              <span class="user-label-text">حساب کاربری</span>
            </a>
            <div class="user-menu-dropdown">
              <div class="user-menu-head">
                <strong><?= e($loggedUser['full_name'] ?: 'مشتری لیدیلند۸۶۶') ?></strong>
                <span dir="ltr"><?= e($loggedUser['mobile']) ?></span>
              </div>
              <a href="/account">مشخصات حساب کاربری</a>
              <a href="/account#orders">سفارش‌های من</a>
              <a href="/account#wishlist">علاقه‌مندی‌ها</a>
              <a href="/cart">سبد خرید</a>
              <a href="/logout" class="logout-link">خروج از حساب</a>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <a href="/login" class="user-trigger" aria-label="ورود و ثبت‌نام">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          <span class="user-label-text">ورود / ثبت‌نام</span>
        </a>
      <?php endif; ?>

      <button type="button" class="cart-link" data-open-cart aria-label="سبد خرید">
        <span class="cart-count js-cart-count" aria-live="polite"><?= toPersianDigits($cartCount) ?></span>
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
          <path d="M3 6h18" />
          <path d="M16 10a4 4 0 0 1-8 0" />
        </svg>
      </button>
    </div>
  </div>

  <!-- Mobile Navigation Panel -->
  <nav class="mobile-nav" id="mobileNavPanel" aria-label="منوی موبایل" hidden>
    <form action="/shop" method="get" style="margin-bottom:8px">
      <input type="search" name="q" class="form-control" aria-label="جستجو در محصولات" placeholder="جستجو در محصولات لیدیلند۸۶۶…" value="<?= e($_GET['q'] ?? '') ?>">
    </form>
    <a href="/">خانه</a>
    <a href="/shop">همه محصولات و دسته‌بندی‌ها</a>
    <a href="/shop?new=1">جدیدترین‌ها</a>
    <a href="/about">درباره ما</a>
    <?php if ($loggedUser): ?>
      <a href="/account">حساب کاربری / علاقه‌مندی‌ها</a>
      <?php if (($loggedUser['role'] ?? '') === 'admin'): ?>
        <a href="/admin">پنل مدیریت فروشگاه</a>
      <?php endif; ?>
      <a href="/logout" style="color:var(--danger)">خروج از حساب</a>
    <?php else: ?>
      <a href="/login">ورود / ثبت‌نام پیامکی</a>
    <?php endif; ?>
    <div class="mobile-nav-cats">
      <?php foreach ($navCategories as $cat): ?>
        <a href="/category/<?= e($cat['slug']) ?>"><?= e($cat['name_fa']) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
</header>

<main id="main-content" tabindex="-1">
<?php if ($flash): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
  </div>
<?php endif; ?>
