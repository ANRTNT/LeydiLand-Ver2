<?php
$dbFooter = Database::getInstance();
$enamadHtml = trim($dbFooter->getSetting('enamad_code', ''));
$storeManager = $dbFooter->getSetting('store_manager', 'خانم اسکندرلو');
$storePhone = $dbFooter->getSetting('store_phone', '۰۹۰۵۹۶۲۸۷۸۴');
$storeAddress = $dbFooter->getSetting('store_address', 'ساری و ارسال به سراسر ایران');
$instaHandle = $dbFooter->getSetting('instagram_handle', '@leydiland_866');
$instaUrl = $dbFooter->getSetting('instagram_url', 'https://www.instagram.com/leydiland_866/');
$baleUrl = $dbFooter->getSetting('bale_url', 'https://ble.ir/leydiland866');
$footerCats = array_slice(getCategoryTree($dbFooter, true), 0, 5);
?>
</main>

<!-- Slide-Over Cart Drawer -->
<div class="drawer-backdrop" id="drawerBackdrop"></div>
<aside class="cart-drawer" id="cartDrawer" aria-label="سبد خرید" aria-hidden="true">
  <div class="cart-drawer-head">
    <strong style="font-size:16px">سبد خرید شما</strong>
    <button type="button" class="icon-btn" data-close-cart aria-label="بستن سبد خرید">✕</button>
  </div>
  <div class="cart-drawer-body" id="drawerCartBody">
    <div class="muted text-center" style="padding:36px 0">در حال بارگذاری…</div>
  </div>
  <div class="cart-drawer-foot">
    <div class="form-field" style="margin-bottom:12px">
      <label class="form-label" for="drawerCheckoutNote" style="font-size:12px">یادداشت سفارش (پیش از تسویه حساب)</label>
      <textarea id="drawerCheckoutNote" class="form-control js-checkout-note" style="height:64px;font-size:12px" placeholder="نکته درباره بسته‌بندی، ساعت ارسال یا سایز…"><?= e($_SESSION['checkout_note'] ?? '') ?></textarea>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <span class="muted">جمع کل کالاها:</span>
      <strong id="drawerCartSubtotal" style="font-size:16px;font-variant-numeric:tabular-nums">۰ تومان</strong>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:10px">
      <a href="/cart" class="btn btn-outline">مشاهده سبد</a>
      <a href="/checkout" class="btn btn-dark">تسویه حساب</a>
    </div>
  </div>
</aside>

<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a href="/" class="brand-logo brand-logo--light" translate="no">
        <img src="/assets/images/logo.jpg" alt="leydiland_866" class="brand-logo-img" width="42" height="42" />
        <span>leydiland_866 <span class="brand-sub">لیدی لند</span></span>
      </a>
      <p class="footer-tagline">لیدی‌لند؛ سادگی در انتخاب، زیبایی در استایل.</p>
      <div style="font-size:12px;color:var(--ink-muted-on-dark);line-height:1.9;margin-bottom:12px">
        مسئول فروشگاه: <?= e($storeManager) ?><br>
        شماره تماس: <a href="tel:<?= e(preg_replace('/\D+/', '', toEnglishDigits($storePhone))) ?>" style="text-decoration:underline"><?= e($storePhone) ?></a>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center">
        <a href="<?= e($instaUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social" style="display:inline-flex;align-items:center;gap:8px">
          <img src="/assets/images/instagram-logo.webp" alt="لوگوی اینستاگرام" width="22" height="22" style="width:22px;height:22px;object-fit:contain;background:#fff;border-radius:6px;padding:3px" />
          <span>اینستاگرام</span>
        </a>
        <span style="color:#52525B">/</span>
        <a href="<?= e($baleUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social" style="display:inline-flex;align-items:center;gap:8px">
          <img src="/assets/images/bale-logo.png" alt="لوگوی بله" width="22" height="22" style="width:22px;height:22px;object-fit:contain;background:#fff;border-radius:6px;padding:3px" />
          <span>چنل بله</span>
        </a>
      </div>
    </div>

    <div>
      <h3 class="footer-heading">کشف لیدی لند</h3>
      <ul class="footer-links">
        <li><a href="/shop">همه محصولات</a></li>
        <li><a href="/shop?new=1">تازه‌های هفته</a></li>
        <?php foreach ($footerCats as $fc): ?>
          <li><a href="/category/<?= e($fc['slug']) ?>"><?= e($fc['name_fa']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div>
      <h3 class="footer-heading">همراهت هستیم</h3>
      <ul class="footer-links">
        <li><a href="/about">داستان ما</a></li>
        <li><a href="/login">ورود / ثبت‌نام پیامکی</a></li>
        <li><a href="/account">حساب کاربری و سفارش‌ها</a></li>
        <li><a href="/cart">سبد خرید</a></li>
      </ul>
    </div>

    <div>
      <h3 class="footer-heading">از دنیای لیدی لند باخبر باش</h3>
      <p class="footer-newsletter-desc">خبرهای تازه، کالکشن‌ها و پیشنهادهای ویژه برای تو.</p>
      <form class="newsletter-form" id="newsletterForm">
        <label for="newsletterEmail" class="sr-only">ایمیل شما</label>
        <input type="email" id="newsletterEmail" name="email" autocomplete="email" spellcheck="false" class="newsletter-input" placeholder="ایمیل شما…" required dir="rtl" />
        <button type="submit" class="newsletter-submit" aria-label="ارسال ایمیل">←</button>
      </form>

      <div class="trust-seals" aria-label="نماد اعتماد الکترونیکی">
        <?php if ($enamadHtml !== ''): ?>
          <div class="enamad-slot">
            <?= $enamadHtml ?>
          </div>
        <?php else: ?>
          <a href="/about" class="enamad-slot" title="نماد اعتماد الکترونیکی (محل کد اینماد قابل تنظیم در پنل ادمین)">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
              <path d="m9 12 2 2 4-4" />
            </svg>
            <div style="display:flex;flex-direction:column;line-height:1.4">
              <strong style="font-size:13px">اینماد</strong>
              <span style="font-size:11px;color:var(--ink-muted-on-dark)">نماد اعتماد الکترونیکی (آماده درج)</span>
            </div>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="container footer-bottom">
    <div class="footer-legal">
      <a href="/about">حریم خصوصی</a>
      <span>/</span>
      <a href="/about">شرایط استفاده و بازگشت</a>
    </div>
    <p class="copyright" dir="ltr" style="margin:0">© <?= date('Y') ?> LEYDILAND_866 • لیدی‌لند</p>
  </div>
</footer>

<div id="toastStack" class="toast-stack" aria-live="polite"></div>
<script src="/assets/js/app.js"></script>
</body>
</html>
