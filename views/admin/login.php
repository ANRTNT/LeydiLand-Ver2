<?php $flash = getFlash(); ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ورود مدیر | لیدیلند۸۶۶ LeydiLand866</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body style="background:var(--surface)">
<div class="auth-card" style="margin-top:80px">
  <div style="text-align:center;margin-bottom:24px">
    <img src="/assets/images/logo.jpg" alt="لیدیلند۸۶۶" style="width:60px;height:60px;border-radius:50%;margin:0 auto 12px;border:1px solid var(--border)">
    <div class="en-font muted" style="font-size:11px;letter-spacing:0.2em">LEYDILAND866 ADMIN</div>
    <h1 style="font-size:21px;font-weight:800;margin:6px 0">ورود به پنل مدیریت فروشگاه</h1>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <form action="/admin/login" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <div class="form-field">
      <label class="form-label" for="adminUsernameInput">نام کاربری مدیر</label>
      <input type="text" id="adminUsernameInput" name="username" class="form-control" dir="ltr" autocomplete="username" required value="<?= e(DEFAULT_ADMIN_USERNAME) ?>">
    </div>
    <div class="form-field">
      <label class="form-label" for="adminPasswordInput">رمز عبور</label>
      <input type="password" id="adminPasswordInput" name="password" class="form-control" dir="ltr" autocomplete="current-password" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn btn-dark btn-block">ورود به پنل مدیریت</button>
  </form>

  <div class="alert alert-info mt-3" style="font-size:12px;margin-bottom:0">
    اطلاعات پیش‌فرض تست محلی:<br>
    نام کاربری: <span dir="ltr"><strong><?= e(DEFAULT_ADMIN_USERNAME) ?></strong></span> | رمز: <span dir="ltr"><strong>LeydiAdmin@2026</strong></span><br>
    (پس از راه‌اندازی، نام کاربری و رمز را در بخش تنظیمات تغییر دهید)
  </div>

  <div class="text-center mt-3">
    <a href="/" class="muted" style="font-size:12px;text-decoration:underline">بازگشت به فروشگاه</a>
  </div>
</div>
</body>
</html>
