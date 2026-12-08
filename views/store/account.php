<div class="container">
  <div class="page-header">
    <div class="breadcrumb"><a href="/">خانه</a> / <span>حساب کاربری</span></div>
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
      <h1 class="page-title">حساب کاربری من — <?= e($user['full_name'] ?: $user['mobile']) ?></h1>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if (($user['role'] ?? '') === 'admin'): ?>
          <a href="/admin" class="btn btn-dark btn-sm">ورود به پنل ادمین</a>
        <?php endif; ?>
        <a href="/logout" class="btn btn-outline btn-sm">خروج از حساب</a>
      </div>
    </div>
  </div>

  <div class="two-col-layout" style="grid-template-columns:1fr 1.6fr">
    <!-- Profile & Default Address Form -->
    <aside class="card-box">
      <h2 style="margin:0 0 18px;font-size:17px">مشخصات و آدرس پیش‌فرض</h2>
      <form action="/account/update" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="field" style="margin-bottom:14px">
          <label for="accMobile">شماره موبایل تاییدشده</label>
          <input type="text" id="accMobile" dir="ltr" value="<?= e($user['mobile']) ?>" disabled>
        </div>
        <div class="field" style="margin-bottom:14px">
          <label for="accFullName">نام و نام خانوادگی</label>
          <input type="text" id="accFullName" name="full_name" autocomplete="name" value="<?= e($user['full_name'] ?? '') ?>">
        </div>
        <div class="form-grid" style="margin-bottom:14px">
          <div class="field">
            <label for="accProvince">استان</label>
            <input type="text" id="accProvince" name="province" autocomplete="address-level1" value="<?= e($user['province'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="accCity">شهر</label>
            <input type="text" id="accCity" name="city" autocomplete="address-level2" value="<?= e($user['city'] ?? '') ?>">
          </div>
        </div>
        <div class="field" style="margin-bottom:14px">
          <label for="accAddress">نشانی کامل</label>
          <textarea id="accAddress" name="address" autocomplete="street-address"><?= e($user['address'] ?? '') ?></textarea>
        </div>
        <div class="field" style="margin-bottom:18px">
          <label for="accPostalCode">کد پستی</label>
          <input type="text" id="accPostalCode" name="postal_code" dir="ltr" inputmode="numeric" autocomplete="postal-code" value="<?= e($user['postal_code'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-dark btn-full">ذخیره مشخصات</button>
      </form>
    </aside>

    <!-- Orders & Wishlist -->
    <div style="display:grid;gap:24px;min-width:0">
      <div class="card-box" id="orders">
        <h2 style="margin:0 0 10px;font-size:17px">سفارش‌های ثبت‌شده شما (<?= toPersianDigits(count($orders)) ?>)</h2>
        <div class="alert alert-info" style="font-size:12px;margin-bottom:14px">
          زمان ارسال سفارش‌ها پس از واریزی و ثبت نهایی: <strong>۲ تا ۴ روز کاری</strong> (تحویل پستی بسته به شهر: ۳ تا ۵ روز کاری).
        </div>
        <?php if (empty($orders)): ?>
          <p class="muted" style="margin:0">هنوز سفارشی ثبت نکرده‌اید. <a href="/shop" style="text-decoration:underline;color:var(--ink)">مشاهده محصولات ←</a></p>
        <?php else: ?>
          <?php foreach ($orders as $ord): $st = orderStatusLabel($ord['status']); ?>
            <div style="border:1px solid var(--border);padding:16px;margin-bottom:12px">
              <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-bottom:10px;border-bottom:1px solid var(--border)">
                <div>
                  <strong class="en-font"><?= e($ord['order_code']) ?></strong>
                  <span class="muted" style="font-size:12px;margin-right:8px"><?= formatGregorianToSimpleJalali($ord['created_at']) ?></span>
                </div>
                <span class="<?= e($st['class']) ?>"><?= e($st['label']) ?></span>
              </div>
              <div style="margin-top:10px;font-size:13px">
                <?php foreach ($ord['items'] as $oi): ?>
                  <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:4px">
                    <span><?= e($oi['product_title']) ?> (<?= !empty($oi['color']) ? e($oi['color']) . ' / ' : '' ?><?= e($oi['size'] ?: 'فری') ?> × <?= toPersianDigits($oi['quantity']) ?>)</span>
                    <span style="font-variant-numeric:tabular-nums;white-space:nowrap"><?= formatPrice((int)$oi['line_total']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border);display:flex;justify-content:space-between;font-size:13px;flex-wrap:wrap;gap:8px">
                <span class="muted">روش ارسال: <?= e($ord['shipping_title']) ?> (<?= formatPrice((int)$ord['shipping_cost']) ?>)</span>
                <strong style="font-variant-numeric:tabular-nums">جمع کل: <?= formatPrice((int)$ord['total_amount']) ?></strong>
              </div>
              <?php if (!empty($ord['customer_note'])): ?>
                <div style="margin-top:8px;font-size:12px;background:var(--surface);padding:8px 10px">
                  <strong>یادداشت شما:</strong> <?= e($ord['customer_note']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card-box" id="wishlist">
        <h2 style="margin:0 0 16px;font-size:17px">علاقه‌مندی‌های من (<?= toPersianDigits(count($wishlistProducts ?? [])) ?>)</h2>
        <?php if (empty($wishlistProducts)): ?>
          <p class="muted" style="margin:0">هنوز محصولی به لیست علاقه‌مندی‌ها اضافه نکرده‌اید. روی آیکون قلب روی محصولات کلیک کنید.</p>
        <?php else: ?>
          <div class="product-grid product-grid--3">
            <?php foreach ($wishlistProducts as $wp): $wPrice = getEffectiveProductPricing($wp)['effective_price']; ?>
              <article class="product-card" style="border:1px solid var(--border);padding:10px;background:#fff">
                <a href="/product/<?= e($wp['slug']) ?>" class="product-thumb" style="margin-bottom:8px">
                  <img src="<?= e($wp['main_image']) ?>" alt="<?= e($wp['title_fa']) ?>" width="400" height="500" loading="lazy">
                </a>
                <h3 class="product-title"><a href="/product/<?= e($wp['slug']) ?>"><?= e($wp['title_fa']) ?></a></h3>
                <div class="product-price" style="margin-bottom:10px"><?= formatPrice($wPrice) ?></div>
                <div style="display:flex;gap:6px;margin-top:auto">
                  <?php if ((int)$wp['stock'] > 0): ?>
                    <button type="button" class="btn btn-dark btn-sm" style="flex:1" onclick="addToCart(<?= (int)$wp['id'] ?>)">افزودن</button>
                  <?php endif; ?>
                  <button type="button" class="btn btn-outline btn-sm" onclick="toggleWishlist(<?= (int)$wp['id'] ?>, this); this.closest('article').remove()">حذف</button>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
