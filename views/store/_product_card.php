<?php
/** @var array $p */
$inStock = (int)$p['stock'] > 0;
$pricing = getEffectiveProductPricing($p);
$hasDiscount = $pricing['has_discount'];
$effectivePrice = $pricing['effective_price'];
$wishlistIds = $wishlistIds ?? getWishlistIds(currentUser());
$isWishlisted = in_array((int)$p['id'], $wishlistIds, true);
$cardColors = parseProductColors($p);
$galleryImgs = parseProductGallery($p);
$secondaryImg = $galleryImgs[1] ?? null;
$primaryColor = $cardColors[0] ?? 'مشکی';
?>
<article class="product-card">
  <div class="product-thumb">
    <a href="/product/<?= e($p['slug']) ?>" class="product-thumb-link" aria-label="<?= e($p['title_fa']) ?>">
      <img src="<?= e($p['main_image']) ?>" alt="<?= e($p['title_fa']) ?>" width="800" height="1000" loading="lazy">
      <?php if ($secondaryImg): ?>
        <img src="<?= e($secondaryImg) ?>" alt="" width="800" height="1000" loading="lazy" class="img-hover" aria-hidden="true">
      <?php endif; ?>
    </a>

    <button type="button" class="wishlist-btn <?= $isWishlisted ? 'is-active' : '' ?>" onclick="toggleWishlist(<?= (int)$p['id'] ?>, this)" title="افزودن به علاقه‌مندی‌ها" aria-label="افزودن <?= e($p['title_fa']) ?> به علاقه‌مندی‌ها">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="<?= $isWishlisted ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
        <path d="M12 20.5s-7-4.5-9-9.2C1.6 8 3.6 4.8 7 4.8c2 0 3.6 1 5 2.7 1.4-1.7 3-2.7 5-2.7 3.4 0 5.4 3.2 4 6.5-2 4.7-9 9.2-9 9.2z"/>
      </svg>
    </button>

    <div class="card-badges">
      <?php if (!$inStock): ?>
        <span class="card-badge card-badge--oos">ناموجود</span>
      <?php else: ?>
        <?php if ((int)($p['is_new'] ?? 0) === 1): ?>
          <span class="card-badge">جدید</span>
        <?php endif; ?>
        <?php if ($hasDiscount): ?>
          <span class="card-badge card-badge--light" style="font-variant-numeric:tabular-nums"><?= toPersianDigits($pricing['discount_percent']) ?>٪−</span>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if ($inStock): ?>
      <button type="button" class="quick-add-btn" onclick="addToCart(<?= (int)$p['id'] ?>)">افزودن سریع +</button>
    <?php else: ?>
      <a href="/product/<?= e($p['slug']) ?>" class="quick-add-btn" style="display:flex;align-items:center;justify-content:center;background:#52525B">ناموجود — مشاهده جزئیات</a>
    <?php endif; ?>
  </div>

  <?php if ($hasDiscount && !empty($pricing['discount_end_ts'])): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;background:var(--dark-bg);color:#fff;padding:3px 8px;margin-bottom:6px" data-discount-end-ts="<?= (int)$pricing['discount_end_ts'] ?>">
      <span>پیشنهاد محدود</span>
      <span class="js-timer-text en-font" style="font-variant-numeric:tabular-nums">--:--:--</span>
    </div>
  <?php endif; ?>

  <div class="product-meta">
    <div style="min-width:0">
      <h3 class="product-title"><a href="/product/<?= e($p['slug']) ?>"><?= e($p['title_fa']) ?></a></h3>
      <div class="product-price-wrap">
        <span class="product-price"><?= formatPrice($effectivePrice) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="old-price"><?= formatPrice((int)$p['price']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <span class="swatch-wrap" title="رنگ‌های موجود">
      <?php foreach (array_slice($cardColors, 0, 2) as $cc): ?>
        <span class="swatch-dot" style="background:<?= e(getColorSwatchHex($cc)) ?>" aria-hidden="true"></span>
      <?php endforeach; ?>
      <span><?= e($primaryColor) ?></span>
    </span>
  </div>
</article>
