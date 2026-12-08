<h1 style="margin:0 0 20px;font-size:22px;font-weight:800">تنظیمات ارسال، پنل پیامک، اینماد و امنیت</h1>

<form action="/admin/settings/save" method="post" class="card-box">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

  <h3 style="margin-top:0;border-bottom:1px solid var(--border);padding-bottom:8px">۱. تعرفه ثابت روش‌های ارسال (تومان)</h3>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px">
    <div class="form-field">
      <label class="form-label">هزینه ثابت پست پیشتاز</label>
      <input type="number" name="shipping_post_cost" class="form-control" dir="ltr" value="<?= e($settings['shipping_post_cost'] ?? '65000') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">هزینه ثابت تیپاکس</label>
      <input type="number" name="shipping_tipax_cost" class="form-control" dir="ltr" value="<?= e($settings['shipping_tipax_cost'] ?? '95000') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">هزینه ثابت ارسال داخل شهری (پیک)</label>
      <input type="number" name="shipping_intracity_cost" class="form-control" dir="ltr" value="<?= e($settings['shipping_intracity_cost'] ?? '80000') ?>">
    </div>
  </div>

  <h3 style="border-bottom:1px solid var(--border);padding-bottom:8px">۲. تنظیمات پیامک (ورود OTP مشتریان + اطلاع‌رسانی خرید و اتمام موجودی)</h3>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:24px">
    <div class="form-field">
      <label class="form-label">سرویس‌دهنده پیامک</label>
      <select name="sms_provider" class="form-control">
        <option value="sandbox" <?= ($settings['sms_provider'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>حالت تست (بدون نیاز به پنل پیامک — نمایش کد در صفحه)</option>
        <option value="kavenegar" <?= ($settings['sms_provider'] ?? '') === 'kavenegar' ? 'selected' : '' ?>>کاوه‌نگار (Kavenegar)</option>
        <option value="melipayamak" <?= ($settings['sms_provider'] ?? '') === 'melipayamak' ? 'selected' : '' ?>>ملی پیامک (Melipayamak)</option>
        <option value="farazsms" <?= ($settings['sms_provider'] ?? '') === 'farazsms' ? 'selected' : '' ?>>فراز اس‌ام‌اس / IPPanel</option>
      </select>
    </div>
    <div class="form-field">
      <label class="form-label">شماره موبایل مدیر برای دریافت پیامک خرید و اتمام موجودی</label>
      <input type="text" name="admin_alert_mobiles" class="form-control" dir="ltr" value="<?= e($settings['admin_alert_mobiles'] ?? DEFAULT_ADMIN_MOBILE) ?>" placeholder="09120000000">
    </div>
    <div class="form-field">
      <label class="form-label">کلید API پنل پیامک (API Key)</label>
      <input type="text" name="sms_api_key" class="form-control" dir="ltr" value="<?= e($settings['sms_api_key'] ?? '') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">شماره خط ارسال‌کننده</label>
      <input type="text" name="sms_sender" class="form-control" dir="ltr" value="<?= e($settings['sms_sender'] ?? '') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">نام پترن / الگو OTP (برای ارسال سریع کاوه‌نگار)</label>
      <input type="text" name="sms_otp_pattern" class="form-control" dir="ltr" value="<?= e($settings['sms_otp_pattern'] ?? '') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">آستانه هشدار کاهش موجودی (تعداد)</label>
      <input type="number" name="low_stock_threshold" class="form-control" dir="ltr" value="<?= e($settings['low_stock_threshold'] ?? '3') ?>">
    </div>
  </div>

  <h3 style="border-bottom:1px solid var(--border);padding-bottom:8px">۳. کد اینماد (Enamad) و اطلاعات تماس</h3>
  <div class="form-field">
    <label class="form-label">کد HTML رسمی اینماد (پس از ثبت دامنه و دریافت از enamad.ir اینجا قرار دهید)</label>
    <textarea name="enamad_code" class="form-control" dir="ltr" placeholder='<a referrerpolicy="origin" target="_blank" href="https://trustseal.enamad.ir/?id=..."><img ...></a>'><?= e($settings['enamad_code'] ?? '') ?></textarea>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:24px">
    <div class="form-field">
      <label class="form-label">مسئول فروشگاه</label>
      <input type="text" name="store_manager" class="form-control" value="<?= e($settings['store_manager'] ?? 'خانم اسکندرلو') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">شماره تماس / پشتیبانی</label>
      <input type="text" name="store_phone" class="form-control" value="<?= e($settings['store_phone'] ?? '۰۹۰۵۹۶۲۸۷۸۴') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">نشانی فروشگاه</label>
      <input type="text" name="store_address" class="form-control" value="<?= e($settings['store_address'] ?? '') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">آیدی نمایشی اینستاگرام</label>
      <input type="text" name="instagram_handle" class="form-control" dir="ltr" value="<?= e($settings['instagram_handle'] ?? '@leydiland_866') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">لینک صفحه اینستاگرام</label>
      <input type="url" name="instagram_url" class="form-control" dir="ltr" value="<?= e($settings['instagram_url'] ?? 'https://www.instagram.com/leydiland_866/') ?>">
    </div>
    <div class="form-field">
      <label class="form-label">لینک چنل فروشگاه در بله (Bale)</label>
      <input type="url" name="bale_url" class="form-control" dir="ltr" value="<?= e($settings['bale_url'] ?? 'https://ble.ir/leydiland866') ?>">
    </div>
  </div>

  <h3 style="border-bottom:1px solid var(--border);padding-bottom:8px">۴. تغییر نام کاربری و رمز عبور مدیر</h3>
  <?php $adminAcc = currentUser(); ?>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;max-width:680px;margin-bottom:18px">
    <div class="form-field" style="margin-bottom:0">
      <label class="form-label">نام کاربری مدیر (حروف انگلیسی و عدد)</label>
      <input type="text" name="new_admin_username" class="form-control" dir="ltr" value="<?= e($adminAcc['username'] ?? DEFAULT_ADMIN_USERNAME) ?>" placeholder="leydiland_mgr">
    </div>
    <div class="form-field" style="margin-bottom:0">
      <label class="form-label">رمز عبور جدید (حداقل ۶ کاراکتر)</label>
      <input type="password" name="new_admin_password" class="form-control" dir="ltr" placeholder="خالی بگذارید اگر تغییری نمی‌دهید">
    </div>
  </div>

  <button type="submit" class="btn btn-dark">ذخیره تمام تنظیمات</button>
</form>
