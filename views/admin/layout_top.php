<?php $flash = getFlash(); ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>پنل مدیریت | لیدیلند۸۶۶ LeydiLand866</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    .admin-shell { display: grid; grid-template-columns: 250px 1fr; min-height: 100vh; }
    .admin-sidebar { background: var(--ink); color: #fff; padding: 24px 18px; display: flex; flex-direction: column; }
    .admin-nav a { display: flex; justify-content: space-between; align-items: center; padding: 11px 14px; color: #d4d4d8; font-size: 13px; margin-bottom: 4px; border-right: 2px solid transparent; }
    .admin-nav a:hover, .admin-nav a.active { background: rgba(255,255,255,0.08); color: #fff; border-right-color: #fff; }
    .admin-main { background: var(--surface); padding: 28px 32px; overflow-x: auto; }
    .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
    .kpi-card { background: #fff; border: 1px solid var(--border); padding: 20px; }
    .kpi-label { font-size: 12px; color: var(--ink-muted); }
    .kpi-val { font-size: 24px; font-weight: 800; margin-top: 6px; }
    @media (max-width: 900px) {
      .admin-shell { grid-template-columns: 1fr; }
      .kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
  </style>
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div style="display:flex;align-items:center;gap:10px;padding-bottom:20px;border-bottom:1px solid rgba(255,255,255,0.12);margin-bottom:20px">
      <img src="/assets/images/logo.jpg" alt="لیدیلند۸۶۶" style="width:40px;height:40px;border-radius:50%;background:#fff">
      <div>
        <strong style="display:block;font-size:15px">پنل مدیریت لیدیلند۸۶۶</strong>
        <span class="en-font" style="font-size:10px;color:#a1a1aa">LEYDILAND866 ADMIN</span>
      </div>
    </div>

    <nav class="admin-nav">
      <a href="/admin" class="<?= ($adminTab ?? '') === 'dashboard' ? 'active' : '' ?>">داشبورد و موجودی</a>
      <a href="/admin/products" class="<?= ($adminTab ?? '') === 'products' ? 'active' : '' ?>">محصولات و انبار</a>
      <a href="/admin/products/new">+ افزودن محصول جدید</a>
      <a href="/admin/categories" class="<?= ($adminTab ?? '') === 'categories' ? 'active' : '' ?>">دسته‌بندی‌ها و زیرشاخه</a>
      <a href="/admin/orders" class="<?= ($adminTab ?? '') === 'orders' ? 'active' : '' ?>">سفارش‌ها و یادداشت‌ها</a>
      <a href="/admin/notifications" class="<?= ($adminTab ?? '') === 'notifications' ? 'active' : '' ?>">
        <span>پیام‌ها و هشدار SMS</span>
        <?php if (!empty($unreadCount)): ?>
          <span style="background:#dc2626;color:#fff;padding:1px 7px;border-radius:99px;font-size:11px"><?= toPersianDigits($unreadCount) ?></span>
        <?php endif; ?>
      </a>
      <a href="/admin/settings" class="<?= ($adminTab ?? '') === 'settings' ? 'active' : '' ?>">تنظیمات ارسال، پیامک و اینماد</a>
    </nav>

    <div style="margin-top:auto;padding-top:20px;border-top:1px solid rgba(255,255,255,0.12);display:grid;gap:8px">
      <a href="/" target="_blank" class="btn btn-outline btn-sm" style="border-color:#fff;color:#fff;background:transparent">مشاهده فروشگاه</a>
      <a href="/logout" class="btn btn-sm" style="background:#27272a;color:#fff">خروج</a>
    </div>
  </aside>

  <div class="admin-main">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
