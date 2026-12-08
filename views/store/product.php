<?php
$inStock = (int)$product['stock'] > 0;
$pricing = getEffectiveProductPricing($product);
$hasDiscount = $pricing['has_discount'];
$effectivePrice = $pricing['effective_price'];
$isWishlisted = in_array((int)$product['id'], getWishlistIds(currentUser()), true);
$firstAvailableSize = '';
foreach ($sizes as $sKey => $sQty) {
    if ((int)$sQty > 0) {
        $firstAvailableSize = (string)$sKey;
        break;
    }
}
?>
<div class="container">
  <div class="page-header" style="padding-bottom:14px">
    <div class="breadcrumb">
      <a href="/">خانه</a> /
      <a href="/shop">محصولات</a>
      <?php if ($parentCategory): ?>
        / <a href="/category/<?= e($parentCategory['slug']) ?>"><?= e($parentCategory['name_fa']) ?></a>
      <?php endif; ?>
      <?php if ($category): ?>
        / <a href="/category/<?= e($category['slug']) ?>"><?= e($category['name_fa']) ?></a>
      <?php endif; ?>
      / <span style="color:var(--ink)"><?= e($product['title_fa']) ?></span>
    </div>
  </div>

  <div class="pdp-grid">
    <!-- Multi-Photo Studio Gallery -->
    <div>
      <div class="pdp-main-img">
        <img id="pdpMainImg" src="<?= e($gallery[0] ?? $product['main_image']) ?>" alt="<?= e($product['title_fa']) ?>" width="800" height="900">
      </div>
      <?php if (count($gallery) > 1): ?>
        <div class="pdp-thumbs">
          <?php foreach ($gallery as $idx => $imgUrl): ?>
            <button type="button" class="pdp-thumb-btn <?= $idx === 0 ? 'is-active' : '' ?>" onclick="selectGalleryImage(this, '<?= e($imgUrl) ?>')" aria-label="نمایش تصویر <?= toPersianDigits($idx + 1) ?>">
              <img src="<?= e($imgUrl) ?>" alt="<?= e($product['title_fa']) ?> - تصویر <?= toPersianDigits($idx + 1) ?>" width="96" height="106">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Product Info -->
    <div>
      <span class="pdp-eyebrow en-font" dir="ltr" translate="no"><?= e($product['title_en'] ?? 'LEYDILAND_866 STUDIO') ?> • SKU: <?= e($product['sku']) ?></span>
      <h1 class="pdp-title"><?= e($product['title_fa']) ?></h1>

      <div class="pdp-price">
        <span><?= formatPrice($effectivePrice) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="old-price" style="font-size:15px"><?= formatPrice((int)$product['price']) ?></span>
          <span class="badge badge-neutral" style="background:var(--dark-bg);color:#fff"><?= toPersianDigits($pricing['discount_percent']) ?>٪ تخفیف</span>
        <?php endif; ?>
        <?php if ($inStock): ?>
          <span class="badge badge-success">موجود (<?= toPersianDigits((int)$product['stock']) ?> عدد)</span>
        <?php else: ?>
          <span class="badge badge-danger">ناموجود</span>
        <?php endif; ?>
      </div>

      <?php if ($hasDiscount && !empty($pricing['discount_end_ts'])): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;background:var(--dark-bg);color:#fff;font-size:12.5px;margin-bottom:16px" data-discount-end-ts="<?= (int)$pricing['discount_end_ts'] ?>">
          <span>زمان باقی‌مانده تا پایان تخفیف ویژه:</span>
          <strong class="js-timer-text en-font" style="font-variant-numeric:tabular-nums">--:--:--</strong>
        </div>
      <?php endif; ?>

      <p class="pdp-short"><?= nl2br(e($product['description'] ?? '')) ?></p>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:12.5px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border)">
        <div><span class="muted">رنگ انتخابی:</span> <strong id="pdpSelectedColorLabel"><?= e($colors[0] ?? 'مشکی') ?></strong></div>
        <div><span class="muted">جنس پارچه:</span> <strong><?= e($product['fabric'] ?: 'پنبه ورزشی') ?></strong></div>
      </div>

      <!-- Color Picker -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
        <span class="pdp-label" style="margin-bottom:0">انتخاب رنگ</span>
        <span class="muted" style="font-size:12px"><?= toPersianDigits(count($colors)) ?> رنگ</span>
      </div>
      <div class="pdp-color-list">
        <?php foreach ($colors as $cIdx => $cName): $hex = getColorSwatchHex($cName); ?>
          <button
            type="button"
            class="color-chip <?= $cIdx === 0 ? 'active' : '' ?>"
            data-color="<?= e($cName) ?>"
            onclick="selectPdpColor(this)">
            <span class="swatch-dot" style="background:<?= e($hex) ?>"></span>
            <span><?= e($cName) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <input type="hidden" id="pdpSelectedColor" value="<?= e($colors[0] ?? 'مشکی') ?>">

      <!-- Size Selector -->
      <?php if ($sizes): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
          <span class="pdp-label" style="margin-bottom:0">انتخاب سایز</span>
          <span id="sizeStockNote" class="muted" style="font-size:12px">
            <?= $firstAvailableSize ? 'موجودی سایز ' . e($firstAvailableSize) . ': ' . toPersianDigits((int)$sizes[$firstAvailableSize]) . ' عدد' : 'تمام سایزها ناموجود است' ?>
          </span>
        </div>
        <div class="pdp-size-grid">
          <?php foreach ($sizes as $sName => $sQty): $avail = (int)$sQty > 0; ?>
            <button
              type="button"
              class="pdp-size-btn <?= $sName === $firstAvailableSize ? 'active' : '' ?>"
              <?= !$avail ? 'disabled' : '' ?>
              data-size="<?= e($sName) ?>"
              data-qty="<?= (int)$sQty ?>"
              onclick="selectPdpSize(this)">
              <?= e($sName) ?>
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <input type="hidden" id="pdpSelectedSize" value="<?= e($firstAvailableSize) ?>">

      <?php if ($inStock): ?>
        <div style="display:flex;gap:10px;margin-top:16px">
          <button type="button" class="btn btn-dark" style="flex:1" onclick="addToCart(<?= (int)$product['id'] ?>, document.getElementById('pdpSelectedSize').value, 1, document.getElementById('pdpSelectedColor').value)">
            افزودن به سبد خرید +
          </button>
          <button type="button" class="btn btn-outline" onclick="addToCart(<?= (int)$product['id'] ?>, document.getElementById('pdpSelectedSize').value, 1, document.getElementById('pdpSelectedColor').value).then(() => window.location='/checkout')">
            خرید سریع
          </button>
          <button type="button" class="btn btn-outline" onclick="toggleWishlist(<?= (int)$product['id'] ?>, this)" aria-label="افزودن به علاقه‌مندی‌ها" style="padding:0 14px">
            <?= $isWishlisted ? '♥' : '♡' ?>
          </button>
        </div>
      <?php else: ?>
        <div class="alert alert-danger mt-2">
          این محصول در حال حاضر ناموجود است. می‌توانید سایر مدل‌های مشابه را در پایین صفحه مشاهده کنید.
        </div>
      <?php endif; ?>

      <p style="font-size:12.5px;color:var(--ink-secondary);margin-top:14px">
        ✓ ارسال سفارش‌ها ۲ تا ۴ روز کاری پس از ثبت نهایی و واریزی • تحویل ۳ تا ۵ روز کاری بسته به شهر
      </p>
    </div>
  </div>

  <!-- Editorial Tabs + Size Guide Table -->
  <div class="pdp-tabs" role="tablist">
    <button type="button" class="pdp-tab is-active" onclick="switchPdpTab(this, 'tabDetails')">جزئیات محصول</button>
    <button type="button" class="pdp-tab" onclick="switchPdpTab(this, 'tabCare')">شستشو و نگهداری</button>
    <button type="button" class="pdp-tab" onclick="switchPdpTab(this, 'tabShipping')">ارسال و بازگشت</button>
  </div>

  <div class="pdp-details-grid">
    <div>
      <div id="tabDetails" class="pdp-tab-panel">
        <h3 style="margin-top:0">ویژگی‌ها و طراحی</h3>
        <ul style="padding-right:18px;color:var(--ink-secondary);line-height:2">
          <li>جنس پارچه: <?= e($product['fabric'] ?: 'پنبه و الیاف ورزشی تنفس‌پذیر') ?></li>
          <li>مناسب برای تمرینات ورزشی، پیلاتس و استایل کژوال روزمره</li>
          <li>دوخت مقاوم با ثبات فرم پس از شستشو</li>
          <li>امکان افزودن یادداشت اختصاصی سفارش زیر سبد خرید</li>
        </ul>
      </div>
      <div id="tabCare" class="pdp-tab-panel" hidden>
        <h3 style="margin-top:0">راهنمای نگهداری و شستشو</h3>
        <p style="color:var(--ink-secondary);line-height:2">
          شستشو با آب سرد (حداکثر ۳۰ درجه) و شوینده ملایم. از سفیدکننده و خشک‌کن حرارتی استفاده نشود تا کشسانی و کیفیت بافت حفظ شود.
        </p>
      </div>
      <div id="tabShipping" class="pdp-tab-panel" hidden>
        <h3 style="margin-top:0">شرایط ارسال و بازگشت</h3>
        <p style="color:var(--ink-secondary);line-height:2">
          سفارش‌ها پس از واریزی و ثبت نهایی ظرف <strong>۲ تا ۴ روز کاری</strong> ارسال می‌شوند و پس از ارسال (بسته به شهر مقصد) طی <strong>۳ تا ۵ روز کاری</strong> با پست پیشتاز یا پیک اختصاصی ساری به دست شما خواهند رسید.
        </p>
      </div>
    </div>

    <div>
      <h3 style="margin-top:0">راهنمای سایز استاندارد (سانتی‌متر)</h3>
      <table class="size-table">
        <thead><tr><th>سایز</th><th>دور سینه</th><th>دور کمر</th><th>دور باسن</th></tr></thead>
        <tbody>
          <tr><td>S</td><td>۸۲–۸۸</td><td>۶۴–۷۰</td><td>۸۸–۹۴</td></tr>
          <tr><td>M</td><td>۸۸–۹۴</td><td>۷۰–۷۶</td><td>۹۴–۱۰۰</td></tr>
          <tr><td>L</td><td>۹۴–۱۰۰</td><td>۷۶–۸۲</td><td>۱۰۰–۱۰۶</td></tr>
          <tr><td>XL</td><td>۱۰۰–۱۰۶</td><td>۸۲–۸۸</td><td>۱۰۶–۱۱۲</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Related Products -->
  <?php if (!empty($related)): ?>
  <section class="section" style="padding-top:20px">
    <div class="section-head">
      <h2 class="section-title">این‌ها هم به تو می‌آیند</h2>
      <a href="/shop" class="section-link">مشاهده همه ←</a>
    </div>
    <div class="product-grid">
      <?php foreach ($related as $p): ?>
        <?php require BASE_PATH . '/views/store/_product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>

<script>
function selectPdpColor(btn) {
  document.querySelectorAll('.color-chip').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  const col = btn.dataset.color;
  document.getElementById('pdpSelectedColor').value = col;
  const lbl = document.getElementById('pdpSelectedColorLabel');
  if (lbl) lbl.textContent = col;
}
function selectGalleryImage(btn, src) {
  document.getElementById('pdpMainImg').src = src;
  document.querySelectorAll('.pdp-thumb-btn').forEach(b => b.classList.remove('is-active'));
  btn.classList.add('is-active');
}
function selectPdpSize(btn) {
  document.querySelectorAll('.pdp-size-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  const sz = btn.dataset.size;
  const qty = btn.dataset.qty;
  document.getElementById('pdpSelectedSize').value = sz;
  const note = document.getElementById('sizeStockNote');
  if (note) note.textContent = 'موجودی سایز ' + sz + ': ' + String(qty).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) + ' عدد';
}
function switchPdpTab(btn, panelId) {
  document.querySelectorAll('.pdp-tab').forEach(t => t.classList.remove('is-active'));
  btn.classList.add('is-active');
  document.querySelectorAll('.pdp-tab-panel').forEach(p => { p.hidden = p.id !== panelId; });
}
</script>
