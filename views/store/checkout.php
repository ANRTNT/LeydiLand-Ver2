<?php
$defaultShipKey = 'post';
$defaultShipCost = $shippingOptions[$defaultShipKey]['cost'];
?>
<div class="container">
  <div class="page-header">
    <div class="breadcrumb"><a href="/">خانه</a> / <a href="/cart">سبد خرید</a> / <span>تکمیل سفارش</span></div>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:12px">
      <h1 class="page-title">یک قدم تا همراهی با تو</h1>
      <a href="/cart" class="section-link">بازگشت به سبد خرید ←</a>
    </div>
  </div>

  <?php if (!$user): ?>
    <div class="card-box mb-3" style="max-width:680px">
      <h3 style="margin:0 0 6px;font-size:16px">۱. تایید شماره موبایل و ورود به حساب کاربری</h3>
      <p class="muted" style="font-size:13px;margin:0 0 14px">برای ثبت سفارش و پیگیری مرسوله در حساب کاربری، لطفا شماره موبایل خود را با کد پیامکی تایید کنید:</p>
      <div id="inlineOtpBox" style="max-width:460px">
        <div id="inlineStep1">
          <label class="form-label" for="inlineMobile">شماره موبایل</label>
          <div style="display:flex;gap:10px">
            <input type="tel" id="inlineMobile" class="form-control" placeholder="09123456789" dir="ltr" style="text-align:left" autocomplete="tel">
            <button type="button" class="btn btn-dark" onclick="sendInlineOtp()">ارسال کد</button>
          </div>
        </div>
        <div id="inlineStep2" style="display:none;margin-top:14px">
          <div id="inlineOtpMsg" class="alert alert-info" style="margin-bottom:10px" aria-live="polite"></div>
          <label class="form-label" for="inlineOtpCode">کد تایید پیامکی</label>
          <div style="display:flex;gap:10px">
            <input type="text" id="inlineOtpCode" inputmode="numeric" class="form-control" maxlength="6" placeholder="کد ۶ رقمی…" dir="ltr" style="text-align:center;letter-spacing:6px;font-weight:700" autocomplete="one-time-code">
            <button type="button" class="btn btn-dark" onclick="verifyInlineOtp()">تایید و ادامه</button>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <form action="/checkout" method="post" class="two-col-layout" id="checkoutForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

    <div>
      <h3 style="margin:0 0 14px">۱. اطلاعات گیرنده و نشانی ارسال</h3>
      <?php if ($user): ?>
        <div class="alert alert-info">حساب کاربری فعال: <strong dir="ltr"><?= e($user['mobile']) ?></strong></div>
      <?php endif; ?>

      <div class="form-grid">
        <div class="field">
          <label for="checkoutCustomerName">نام و نام خانوادگی *</label>
          <input type="text" id="checkoutCustomerName" name="customer_name" required autocomplete="name" value="<?= e($user['full_name'] ?? '') ?>" placeholder="نام کامل تحویل‌گیرنده…">
        </div>
        <div class="field">
          <label for="checkoutPostalCode">کد پستی ۱۰ رقمی *</label>
          <input type="text" id="checkoutPostalCode" name="postal_code" dir="ltr" inputmode="numeric" required autocomplete="postal-code" value="<?= e($user['postal_code'] ?? '') ?>" placeholder="4818613448">
        </div>
        <div class="field">
          <label for="checkoutProvince">استان *</label>
          <input type="text" id="checkoutProvince" name="province" required autocomplete="address-level1" value="<?= e($user['province'] ?? 'تهران') ?>" placeholder="مثلا مازندران یا تهران…">
        </div>
        <div class="field">
          <label for="checkoutCity">شهر *</label>
          <input type="text" id="checkoutCity" name="city" required autocomplete="address-level2" value="<?= e($user['city'] ?? 'تهران') ?>" placeholder="مثلا ساری یا تهران…">
        </div>
        <div class="field field-full">
          <label for="checkoutAddress">نشانی دقیق پستی *</label>
          <textarea id="checkoutAddress" name="address" required autocomplete="street-address" placeholder="خیابان، کوچه، پلاک، واحد…"><?= e($user['address'] ?? '') ?></textarea>
        </div>
      </div>

      <h3 style="margin:0 0 12px">۲. روش ارسال (تعرفه ثابت)</h3>
      <?php
        $initSariOk = isEligibleForSariCourier($user['province'] ?? 'تهران', $user['city'] ?? 'تهران', $user['postal_code'] ?? '');
      ?>
      <?php foreach ($shippingOptions as $sKey => $opt): ?>
        <?php $isCourier = ($sKey === 'intracity'); ?>
        <label
          class="option-card <?= $sKey === $defaultShipKey ? 'is-selected' : '' ?>"
          <?= $isCourier ? 'id="sariCourierOption" style="' . ($initSariOk ? '' : 'display:none;') . '"' : '' ?>
          data-cost="<?= (int)$opt['cost'] ?>"
          onclick="selectShippingMethod(this, <?= (int)$opt['cost'] ?>)">
          <div style="display:flex;align-items:center;gap:12px">
            <input type="radio" name="shipping_method" value="<?= e($sKey) ?>" <?= $sKey === $defaultShipKey ? 'checked' : '' ?>>
            <div>
              <strong style="display:block;font-size:14px"><?= e($opt['title']) ?></strong>
              <span class="muted" style="font-size:12px"><?= e($opt['desc']) ?></span>
            </div>
          </div>
          <strong style="font-variant-numeric:tabular-nums;white-space:nowrap"><?= formatPrice((int)$opt['cost']) ?></strong>
        </label>
      <?php endforeach; ?>
      <div id="sariCourierHint" class="muted" style="font-size:12px;margin:6px 0 16px;display:<?= $initSariOk ? 'none' : 'block' ?>">
        توجه: گزینه «ارسال داخل شهری (پیک)» فقط در صورت انتخاب استان <strong>مازندران</strong>، شهر <strong>ساری</strong> و کد پستی بین <strong>۴۸۱۱ تا ۴۸۱۹</strong> فعال و نمایش داده می‌شود.
      </div>

      <div class="alert alert-info" style="margin-bottom:20px;line-height:1.95">
        <strong>شرایط ارسال و بازگشت سفارش‌ها:</strong><br>
        • پس از واریزی و ثبت سفارش نهایی، سفارش شما ظرف <strong>۲ تا ۴ روز کاری</strong> آماده‌سازی و ارسال می‌شود و بسته به شهر مقصد طی <strong>۳ تا ۵ روز کاری</strong> تحویل خواهد شد.<br>
        • امکان هماهنگی برای تعویض سایز یا بازگشت کالا در صورت استفاده نشدن و سلامت تگ و بسته‌بندی تا <strong>۷ روز پس از تحویل</strong> با تماس با پشتیبانی فروشگاه فراهم است.
      </div>

      <div class="field">
        <label for="checkoutOrderNote">۳. یادداشت سفارش (پیش از تسویه حساب)</label>
        <textarea id="checkoutOrderNote" name="customer_note" class="js-checkout-note" placeholder="یادداشت شما برای این سفارش…"><?= e($cartData['note']) ?></textarea>
      </div>
    </div>

    <aside class="summary-card">
      <h2>خلاصه سفارش</h2>
      <div style="border-bottom:1px solid var(--border);padding-bottom:12px;margin-bottom:14px">
        <?php foreach ($cartData['items'] as $it): ?>
          <div class="summary-line">
            <span><?= e($it['product']['title_fa']) ?> (<?= e($it['color'] ?: 'مشکی') ?> / <?= e($it['size'] ?: 'فری') ?> × <?= toPersianDigits($it['qty']) ?>)</span>
            <strong style="white-space:nowrap"><?= formatPrice($it['line_total']) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="summary-line">
        <span>جمع کالاها</span>
        <span><?= formatPrice($cartData['subtotal']) ?></span>
      </div>
      <div class="summary-line">
        <span>هزینه ارسال ثابت</span>
        <span id="checkoutShippingCost"><?= formatPrice($defaultShipCost) ?></span>
      </div>
      <div class="summary-total">
        <span>مبلغ قابل پرداخت</span>
        <span id="checkoutGrandTotal"><?= formatPrice($cartData['subtotal'] + $defaultShipCost) ?></span>
      </div>

      <p class="muted" style="font-size:11.5px;margin:0 0 12px;line-height:1.7">
        ارسال سفارش‌ها ۲ تا ۴ روز کاری پس از ثبت نهایی و واریزی انجام می‌شود.
      </p>

      <button type="submit" class="btn btn-dark btn-full" <?= !$user ? 'disabled title="ابتدا شماره موبایل خود را در بالا تایید کنید"' : '' ?>>
        <?= $user ? 'ثبت نهایی سفارش ←' : 'ابتدا تایید پیامکی موبایل را انجام دهید' ?>
      </button>
    </aside>
  </form>
</div>

<script>
const subtotalAmount = <?= (int)$cartData['subtotal'] ?>;
function toFa(n) { return Number(n).toLocaleString('en-US').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) + ' تومان'; }
function selectShippingMethod(labelEl, cost) {
  document.querySelectorAll('.option-card').forEach(el => el.classList.remove('is-selected'));
  labelEl.classList.add('is-selected');
  document.getElementById('checkoutShippingCost').textContent = toFa(cost);
  document.getElementById('checkoutGrandTotal').textContent = toFa(subtotalAmount + cost);
}

function normalizeFa(s) {
  const fa = '۰۱۲۳۴۵۶۷۸۹';
  const ar = '٠١٢٣٤٥٦٧٨٩';
  return String(s || '')
    .replace(/[۰-۹]/g, c => fa.indexOf(c))
    .replace(/[٠-٩]/g, c => ar.indexOf(c))
    .replace(/ي/g, 'ی')
    .replace(/ك/g, 'ک')
    .trim();
}

function updateSariCourierVisibility() {
  const prov = normalizeFa(document.getElementById('checkoutProvince')?.value);
  const city = normalizeFa(document.getElementById('checkoutCity')?.value);
  const zip  = normalizeFa(document.getElementById('checkoutPostalCode')?.value).replace(/\D/g, '');
  const eligible = prov.includes('مازندران') && city.includes('ساری') && /^481[1-9]\d{6}$/.test(zip);

  const courierLabel = document.getElementById('sariCourierOption');
  const hint = document.getElementById('sariCourierHint');
  if (!courierLabel) return;

  courierLabel.style.display = eligible ? 'flex' : 'none';
  if (hint) hint.style.display = eligible ? 'none' : 'block';

  const courierRadio = courierLabel.querySelector('input[type="radio"]');
  if (!eligible && courierRadio && courierRadio.checked) {
    const postLabel = document.querySelector('input[name="shipping_method"][value="post"]')?.closest('.option-card');
    if (postLabel) {
      postLabel.querySelector('input[type="radio"]').checked = true;
      selectShippingMethod(postLabel, parseInt(postLabel.dataset.cost || '0', 10));
    }
  }
}

['checkoutProvince', 'checkoutCity', 'checkoutPostalCode'].forEach(id => {
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener('input', updateSariCourierVisibility);
    el.addEventListener('change', updateSariCourierVisibility);
  }
});
updateSariCourierVisibility();

async function sendInlineOtp() {
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const mobile = document.getElementById('inlineMobile').value;
  const fd = new FormData();
  fd.append('csrf_token', csrf);
  fd.append('mobile', mobile);
  const res = await fetch('/api/auth/send-otp', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) {
    if (window.showToast) window.showToast(data.message, 'error');
    return;
  }
  document.getElementById('inlineStep2').style.display = 'block';
  let msg = data.message;
  if (data.sandbox && data.demo_code) {
    msg += ' — کد تست پیامکی: ' + data.demo_code;
    document.getElementById('inlineOtpCode').value = data.demo_code;
  }
  document.getElementById('inlineOtpMsg').textContent = msg;
}

async function verifyInlineOtp() {
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const fd = new FormData();
  fd.append('csrf_token', csrf);
  fd.append('mobile', document.getElementById('inlineMobile').value);
  fd.append('code', document.getElementById('inlineOtpCode').value);
  fd.append('next', '/checkout');
  const res = await fetch('/api/auth/verify-otp', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) {
    if (window.showToast) window.showToast(data.message, 'error');
    return;
  }
  window.location.reload();
}
</script>
