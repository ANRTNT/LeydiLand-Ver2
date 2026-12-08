<?php
$instaHref = !empty($instaUrl) ? $instaUrl : 'https://www.instagram.com/leydiland_866/';
$baleHref = !empty($baleUrl) ? $baleUrl : 'https://ble.ir/leydiland866';
?>
<section class="story-split">
  <div class="story-copy">
    <span class="story-eyebrow en-font" dir="ltr">ABOUT LEYDILAND866</span>
    <h1 class="story-title">درباره و ارتباط با لیدیلند۸۶۶</h1>
    <p class="story-text">
      برند <strong>لیدیلند۸۶۶ (<span translate="no">LeydiLand866</span>)</strong> با هدف طراحی پوشاک ورزشی و روزمره مینیمال متولد شد؛ لباس‌هایی که با برش دقیق، پارچه‌های تنفس‌پذیر و پالت خنثی سفید و مشکی، در تمرین و استایل روزمره همراه همیشگی تو هستند.
    </p>
    <p class="story-text">
      تمام سفارش‌ها با کنترل دقیق موجودی انبار و ارسال از طریق پست پیشتاز، تیپاکس و پیک شهری ساری پردازش و از طریق پیامک اطلاع‌رسانی می‌شوند.
    </p>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
      <a href="/shop" class="btn btn-dark">مشاهده کلکسیون ←</a>
      <a href="<?= e($baleHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display:inline-flex;align-items:center;gap:8px">
        <img src="/assets/images/bale-logo.png" alt="لوگوی بله" width="20" height="20" style="width:20px;height:20px;object-fit:contain;background:#fff;border-radius:5px;padding:2px" />
        <span>چنل فروشگاه در بله</span>
      </a>
    </div>
  </div>
  <div class="split-media">
    <img src="/assets/images/story.jpg" alt="درباره فروشگاه لیدیلند۸۶۶" width="720" height="540">
  </div>
</section>

<div class="container section">
  <div class="two-col-layout" style="grid-template-columns:1.2fr 0.8fr;padding-bottom:0">
    <div>
      <h2 style="margin:0 0 14px;font-size:22px">ارزش‌های استودیو لیدیلند۸۶۶</h2>
      <div class="trust-grid" style="text-align:right">
        <div class="card-box">
          <h3>+۴۰ مدل دائمی</h3>
          <p class="muted" style="margin:6px 0 0;font-size:13px">تیشرت، لگ، نیم‌تنه، دورس و ست‌های باشگاهی</p>
        </div>
        <div class="card-box">
          <h3>تعرفه ارسال ثابت</h3>
          <p class="muted" style="margin:6px 0 0;font-size:13px">پست پیشتاز، تیپاکس و پیک شهری ساری</p>
        </div>
        <div class="card-box">
          <h3>پشتیبانی مستقیم</h3>
          <p class="muted" style="margin:6px 0 0;font-size:13px">پیگیری پیامکی، اینستاگرام و چنل بله</p>
        </div>
      </div>
    </div>

    <aside class="card-box" style="text-align:center">
      <img src="/assets/images/logo.jpg" alt="لیدیلند۸۶۶ LeydiLand866" width="96" height="96" style="width:96px;height:96px;border-radius:50%;margin:0 auto 14px;border:1px solid var(--border);object-fit:cover">
      <div class="en-font" style="font-size:16px;font-weight:800;letter-spacing:0.14em" translate="no">LEYDILAND866</div>
      <div class="muted mt-1" style="font-size:13px">لیدیلند۸۶۶ • پوشاک ورزشی مینیمال</div>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:13px;line-height:2.1;text-align:right">
        <div><strong>تلفن پشتیبانی:</strong> <?= e($storePhone) ?></div>
        <div><strong>نشانی استودیو:</strong> <?= e($storeAddress) ?></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:16px">
        <a href="<?= e($instaHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="display:inline-flex;align-items:center;justify-content:center;gap:8px">
          <img src="/assets/images/instagram-logo.webp" alt="لوگوی اینستاگرام" width="18" height="18" style="width:18px;height:18px;object-fit:contain;background:#fff;border-radius:4px;padding:2px" />
          <span>اینستاگرام</span>
        </a>
        <a href="<?= e($baleHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-dark btn-sm" style="display:inline-flex;align-items:center;justify-content:center;gap:8px">
          <img src="/assets/images/bale-logo.png" alt="لوگوی بله" width="18" height="18" style="width:18px;height:18px;object-fit:contain;background:#fff;border-radius:4px;padding:2px" />
          <span>چنل بله</span>
        </a>
      </div>
    </aside>
  </div>
</div>
