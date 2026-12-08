<?php
// Pick top 3 categories for Editorial Grid from DB while falling back gracefully
$editorialSpots = [
    ['slug' => 'hoodie-sweatshirt', 'fallback_title' => 'آرامش در حرکت', 'sub' => 'YOGA & LOUNGE', 'img' => '/assets/images/jacket.jpg'],
    ['slug' => 'leggings-pants', 'fallback_title' => 'همراه هر تمرین', 'sub' => 'TRAINING & STUDIO', 'img' => '/assets/images/legging.jpg'],
    ['slug' => 'tshirts-tops', 'fallback_title' => 'روزمره، اما متفاوت', 'sub' => 'EVERYDAY MINIMAL', 'img' => '/assets/images/tee.jpg'],
];
?>

<!-- Hero Split Banner -->
<section class="hero-split">
  <div class="hero-copy">
    <span class="hero-eyebrow en-font" dir="ltr">MOVE WITH YOUR OWN RHYTHM</span>
    <h1 class="hero-title">رها باش.<br>خودت باش.</h1>
    <p class="hero-sub">
      طراحی ساده، عملکرد بی‌مرز. مجموعه تخصصی پوشاک ورزشی و روزمره زنانه لیدیلند۸۶۶ با پارچه‌های تنفس‌پذیر و برش دقیق.
    </p>
    <div style="display:flex;flex-wrap:wrap;gap:12px">
      <a href="/shop" class="btn btn-light">کالکشن جدید را کشف کن ←</a>
      <a href="/shop?new=1" class="btn btn-outline" style="border-color:rgba(255,255,255,0.45);color:#fff">تازه‌های هفته</a>
    </div>
    <span class="hero-collection-tag en-font" dir="ltr">THE MOVE COLLECTION / LEYDILAND866</span>
  </div>
  <div class="hero-media">
    <img src="/assets/images/hero.jpg" alt="کالکشن موو لیدیلند۸۶۶ LeydiLand866" width="720" height="560" fetchpriority="high" />
  </div>
</section>

<!-- Quick Category Pills Strip -->
<section class="container" style="padding:28px 32px 0">
  <div class="pill-row">
    <a href="/shop" class="pill is-active">همه محصولات</a>
    <?php foreach ($categoryTree as $cat): ?>
      <a href="/category/<?= e($cat['slug']) ?>" class="pill"><?= e($cat['name_fa']) ?></a>
    <?php endforeach; ?>
  </div>
</section>

<!-- Editorial 3-Col Spotlight -->
<section class="section container">
  <div class="section-head">
    <h2 class="section-title">حرکت، به سبک تو</h2>
    <a href="/shop" class="section-link">همه دسته‌بندی‌ها ←</a>
  </div>
  <div class="editorial-grid">
    <?php foreach ($editorialSpots as $spot): ?>
      <a href="/category/<?= e($spot['slug']) ?>" class="editorial-card">
        <div class="editorial-thumb">
          <img src="<?= e($spot['img']) ?>" alt="<?= e($spot['fallback_title']) ?>" width="640" height="700" loading="lazy" />
        </div>
        <div class="editorial-row">
          <span><?= e($spot['fallback_title']) ?></span>
          <span>←</span>
        </div>
        <span class="editorial-sub en-font" dir="ltr"><?= e($spot['sub']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- New Arrivals -->
<section class="section container" style="padding-top:16px">
  <div class="section-head">
    <h2 class="section-title">تازه‌های لیدیلند۸۶۶</h2>
    <a href="/shop?new=1" class="section-link">مشاهده همه ←</a>
  </div>
  <div class="product-grid">
    <?php foreach (array_slice($newDrops, 0, 8) as $p): ?>
      <?php require BASE_PATH . '/views/store/_product_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<!-- Brand Story Split -->
<section class="story-split">
  <div class="story-copy">
    <span class="story-eyebrow en-font" dir="ltr">MORE THAN ACTIVEWEAR</span>
    <h2 class="story-title">قدرت، در سادگی‌ست.</h2>
    <p class="story-text">
      ما به زیبایی بی‌تکلف باور داریم؛ به لباس‌هایی که با تو حرکت می‌کنند و جایی برای خودت بودن می‌سازند. لیدیلند۸۶۶، همراه هر روز و هر تمرین تو.
    </p>
    <a href="/about" class="btn btn-dark">داستان لیدیلند۸۶۶ ←</a>
  </div>
  <div class="split-media">
    <img src="/assets/images/story.jpg" alt="داستان برند لیدیلند۸۶۶" width="640" height="480" loading="lazy" />
  </div>
</section>

<!-- Featured Showcase Grid -->
<section class="section container">
  <div class="section-head">
    <h2 class="section-title">ویترین برگزیده لیدیلند۸۶۶</h2>
    <a href="/shop" class="section-link">مشاهده همه محصولات ←</a>
  </div>
  <div class="product-grid">
    <?php foreach (array_slice($showcaseAll, 0, 8) as $p): ?>
      <?php require BASE_PATH . '/views/store/_product_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<!-- Statement Banner -->
<section class="statement-banner" style="border-top:1px solid var(--border)">
  <h2 class="statement-title">کمتر، اما بهتر.</h2>
  <p class="statement-sub">ضروری‌هایی که همیشه می‌پوشی — از استودیو تا استایل روزمره.</p>
  <a href="/shop" class="btn btn-dark">خرید ضروری‌ها ←</a>
</section>

<!-- Trust Bar -->
<section class="trust-bar">
  <div class="container trust-grid">
    <div>
      <h3>ارسال به سراسر ایران</h3>
      <p>پست پیشتاز، تیپاکس و پیک شهری ساری با تعرفه شفاف</p>
    </div>
    <div>
      <h3>انتخاب دقیق و موجودی آنی</h3>
      <p>جدول سایز واقعی و کنترل خودکار رنگ و سایز در انبار</p>
    </div>
    <div>
      <h3>تایید پیامکی و خرید امن</h3>
      <p>ورود سریع بدون نیاز به رمز عبور و پیگیری لحظه‌ای سفارش</p>
    </div>
  </div>
</section>
