<div class="container">
  <div class="page-header">
    <div class="breadcrumb"><a href="/">خانه</a> / <span>سبد خرید</span></div>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:12px">
      <h1 class="page-title">سبد خرید تو (<?= toPersianDigits($cartData['count']) ?>)</h1>
      <a href="/shop" class="section-link">ادامه خرید ←</a>
    </div>
  </div>

  <?php if (empty($cartData['items'])): ?>
    <div style="padding:36px 0 80px">
      <p class="muted" style="margin-bottom:20px">سبد خرید شما در حال حاضر خالی است.</p>
      <a href="/shop" class="btn btn-dark">مشاهده محصولات ←</a>
    </div>
  <?php else: ?>
    <div class="two-col-layout">
      <div>
        <?php foreach ($cartData['items'] as $it): ?>
          <div class="cart-row">
            <div class="cart-row-img">
              <a href="/product/<?= e($it['product']['slug']) ?>" style="display:block;width:100%;height:100%">
                <img src="<?= e($it['product']['main_image']) ?>" alt="<?= e($it['product']['title_fa']) ?>" width="96" height="116">
              </a>
            </div>

            <div style="min-width:0">
              <h3 class="product-title" style="font-size:15px;margin-bottom:4px">
                <a href="/product/<?= e($it['product']['slug']) ?>"><?= e($it['product']['title_fa']) ?></a>
              </h3>
              <p style="margin:0 0 6px;font-size:12.5px;color:var(--ink-muted)">
                رنگ: <?= e($it['color'] ?: 'مشکی') ?> / سایز: <?= e($it['size'] ?: 'فری سایز') ?>
              </p>
              <strong style="font-variant-numeric:tabular-nums"><?= formatPrice($it['unit_price']) ?></strong>
              <span class="muted" style="font-size:12px;margin-right:8px">
                (جمع: <?= formatPrice($it['line_total']) ?>)
              </span>
              <div>
                <div class="qty-box">
                  <button type="button" aria-label="افزایش تعداد" onclick="updateCartQty('<?= e($it['key']) ?>', <?= min($it['max_stock'], $it['qty'] + 1) ?>)">+</button>
                  <span><?= toPersianDigits($it['qty']) ?></span>
                  <button type="button" aria-label="کاهش تعداد" onclick="updateCartQty('<?= e($it['key']) ?>', <?= $it['qty'] - 1 ?>)">−</button>
                </div>
              </div>
            </div>

            <button type="button" class="icon-btn" onclick="updateCartQty('<?= e($it['key']) ?>', 0)" style="width:auto;padding:0 10px;font-size:12.5px;color:var(--danger)">
              حذف
            </button>
          </div>
        <?php endforeach; ?>

        <!-- Required Persistent Checkout Note Directly Under Cart Before Settlement -->
        <div class="card-box mt-3">
          <label class="form-label" for="cartPageCheckoutNote">یادداشت زیر سبد خرید (قبل از تسویه حساب)</label>
          <p class="muted" style="font-size:12px;margin-top:0">هرگونه توضیح درباره ساعت ارسال، بسته‌بندی هدیه یا جزئیات سفارش را اینجا بنویسید؛ به صورت خودکار روی سفارش شما ثبت می‌شود:</p>
          <textarea id="cartPageCheckoutNote" class="form-control js-checkout-note" style="height:88px" placeholder="مثال: لطفا بسته‌بندی هدیه مشکی انجام شود و قبل از ارسال با من تماس بگیرید…"><?= e($cartData['note']) ?></textarea>
        </div>
      </div>

      <aside class="summary-card">
        <h2>خلاصه سفارش</h2>
        <div class="summary-line">
          <span>تعداد اقلام</span>
          <span><?= toPersianDigits($cartData['count']) ?> عدد</span>
        </div>
        <div class="summary-line">
          <span>جمع سبد خرید</span>
          <span><?= formatPrice($cartData['subtotal']) ?></span>
        </div>
        <div class="summary-total">
          <span>مبلغ کالاها</span>
          <span><?= formatPrice($cartData['subtotal']) ?></span>
        </div>
        <p class="muted" style="font-size:12px;margin:0 0 16px">
          هزینه ارسال ثابت (پست پیشتاز، تیپاکس یا پیک شهری ساری) در مرحله بعد محاسبه می‌شود.
        </p>
        <a href="/checkout" class="btn btn-dark btn-full">ادامه و ثبت سفارش ←</a>
      </aside>
    </div>
  <?php endif; ?>
</div>
