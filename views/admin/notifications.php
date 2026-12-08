<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div>
    <h1 style="margin:0;font-size:22px;font-weight:800">مرکز پیام‌های پنل و گزارش پیامک‌ها (SMS)</h1>
    <span class="muted" style="font-size:12px">اعلان خودکار هنگام خرید مشتری، کاهش موجودی یا ناموجود شدن کالا</span>
  </div>
  <form action="/admin/notifications/read-all" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <button type="submit" class="btn btn-outline btn-sm">علامت‌گذاری همه به عنوان خوانده‌شده</button>
  </form>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">
  <div class="card-box">
    <h3 style="margin-top:0">اعلان‌های داخل پنل ادمین</h3>
    <?php foreach ($notifications as $n): ?>
      <div style="border:1px solid var(--border);padding:14px;margin-bottom:10px;background:<?= (int)$n['is_read'] === 0 ? '#fafafa' : '#fff' ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <strong><?= e($n['title']) ?></strong>
          <span class="<?= $n['type'] === 'out_of_stock' ? 'badge-danger' : ($n['type'] === 'new_order' ? 'badge-success' : 'badge-info') ?>">
            <?= $n['type'] === 'new_order' ? 'خرید جدید' : ($n['type'] === 'out_of_stock' ? 'اتمام موجودی' : 'کمبود موجودی') ?>
          </span>
        </div>
        <p style="margin:0 0 6px;font-size:13px"><?= e($n['message']) ?></p>
        <div class="muted" style="font-size:11px;display:flex;justify-content:space-between">
          <span><?= formatGregorianToSimpleJalali($n['created_at']) ?></span>
          <span><?= (int)$n['sms_sent'] === 1 ? '✓ پیامک به مدیر ارسال شد' : 'اعلان داخلی' ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card-box">
    <h3 style="margin-top:0">لاگ پیامک‌های ارسالی (OTP، خرید، هشدار موجودی)</h3>
    <table class="data-table">
      <thead>
        <tr>
          <th>گیرنده</th>
          <th>موضوع</th>
          <th>متن</th>
          <th>وضعیت</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($smsLogs as $log): ?>
        <tr>
          <td dir="ltr"><?= e($log['recipient']) ?></td>
          <td><?= e($log['purpose']) ?></td>
          <td style="font-size:11px;max-width:240px"><?= e($log['message']) ?></td>
          <td><span class="badge-neutral"><?= e($log['provider'] . ' / ' . $log['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($smsLogs)): ?>
          <tr><td colspan="4" class="text-center muted">هنوز پیامکی ثبت نشده است.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
