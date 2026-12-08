<?php
$instaHref = !empty($instaUrl) ? $instaUrl : 'https://www.instagram.com/leydiland_866/';
$baleHref = !empty($baleUrl) ? $baleUrl : 'https://ble.ir/leydiland866';
$mgrName = !empty($storeManager) ? $storeManager : 'خانم اسکندرلو';
?>
<section class="story-split">
  <div class="story-copy">
    <span class="story-eyebrow en-font" dir="ltr">ABOUT LEYDILAND_866</span>
    <h1 class="story-title">درباره برند لیدی‌لند (<span class="en-font" translate="no">LeydiLand_866</span>)</h1>
    <p class="story-text">
      برند <strong>لیدی‌لند (<span translate="no">LeydiLand_866</span>)</strong> با هدف ارائه پوشاک روزمره، مینیمال و کاربردی متولد شد. ما در لیدی‌لند باور داریم که شیک‌پوشی همیشه به معنای دنبال کردن مدهای زودگذر نیست؛ بلکه انتخاب لباس‌هایی است که در عین سادگی و زیبایی، کاربردی، خوش‌دوخت و متناسب با سبک زندگی روزمره شما باشند.
    </p>
    <p class="story-text">
      به همین دلیل، مجموعه‌ای از لباس‌های ساده، مینیمال و خوش‌استایل را با قیمت‌های مناسب و اقتصادی، در طیف رنگ‌بندی متنوع و کاربردی برای شما فراهم می‌کنیم؛ انتخاب‌هایی که بتوانید بارها و به‌راحتی در استایل روزمره خود از آن‌ها استفاده کنید.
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
    <img src="/assets/images/story.jpg" alt="درباره فروشگاه لیدی‌لند" width="720" height="540">
  </div>
</section>

<div class="container section">
  <div class="two-col-layout" style="grid-template-columns:1.25fr 0.75fr;padding-bottom:0">
    <div style="display:grid;gap:18px">
      <div class="card-box">
        <h2 style="margin:0 0 10px;font-size:19px">ثبت، پردازش و ارسال سفارش‌ها</h2>
        <p style="margin:0;color:var(--ink-secondary);line-height:1.95;font-size:14px">
          تمامی سفارش‌های شما پس از ثبت، با کنترل دقیق موجودی انبار پردازش می‌شوند و پس از واریزی و ثبت سفارش نهایی ظرف <strong>۲ تا ۴ روز کاری</strong> از طریق پست پیشتاز به سراسر ایران و پیک شهری در ساری ارسال خواهند شد. بسته به شهر مقصد، مرسوله‌ها طی <strong>۳ تا ۵ روز کاری</strong> پس از ارسال به دست شما می‌رسند. همچنین مراحل ثبت و ارسال سفارش از طریق پیامک به اطلاع شما خواهد رسید تا با اطمینان بیشتری خرید خود را پیگیری کنید.
        </p>
      </div>

      <div class="card-box">
        <h2 style="margin:0 0 10px;font-size:19px">اعتماد و پشتیبانی</h2>
        <p style="margin:0 0 12px;color:var(--ink-secondary);line-height:1.95;font-size:14px">
          لیدی‌لند دارای نماد اعتماد الکترونیکی (اینماد) است و همواره تلاش می‌کند با ارائه اطلاعات شفاف، پاسخ‌گویی مناسب و احترام به اعتماد مشتریان، تجربه خریدی مطمئن و رضایت‌بخش برای شما فراهم کند.
        </p>
        <p style="margin:0;font-weight:700;font-size:14.5px">لیدی‌لند؛ سادگی در انتخاب، زیبایی در استایل</p>
      </div>
    </div>

    <aside class="card-box" style="text-align:center">
      <img src="/assets/images/logo.jpg" alt="لیدی‌لند LeydiLand_866" width="96" height="96" style="width:96px;height:96px;border-radius:50%;margin:0 auto 14px;border:1px solid var(--border);object-fit:cover">
      <div class="en-font" style="font-size:16px;font-weight:800;letter-spacing:0.14em" translate="no">LEYDILAND_866</div>
      <div class="muted mt-1" style="font-size:13px">لیدی لند • سادگی در انتخاب، زیبایی در استایل</div>

      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:13px;line-height:2.1;text-align:right">
        <div><strong>اطلاعات تماس و پیگیری سفارش‌ها:</strong></div>
        <div><strong>مسئول فروشگاه:</strong> <?= e($mgrName) ?></div>
        <div>
          <strong>شماره تماس:</strong>
          <a href="tel:<?= e(preg_replace('/\D+/', '', toEnglishDigits($storePhone))) ?>" dir="ltr" style="text-decoration:underline;font-weight:700">
            <?= e($storePhone) ?>
          </a>
        </div>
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
