<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px">
  <div>
    <h1 style="margin:0;font-size:22px;font-weight:800">داشبورد مدیریت لیدیلند۸۶۶</h1>
    <span class="muted" style="font-size:12px">نمای کلی فروش، حساب مشتریان، موجودی کالاها و هشدارهای پیامکی</span>
  </div>
  <a href="/admin/products/new" class="btn btn-dark btn-sm">+ افزودن محصول جدید</a>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">کل فروش ثبت‌شده</div>
    <div class="kpi-val"><?= formatPrice($totalRevenue) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">تعداد سفارش‌ها</div>
    <div class="kpi-val"><?= toPersianDigits(count($orders)) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">مشتریان عضو</div>
    <div class="kpi-val"><?= toPersianDigits(count($users)) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">هشدار اتمام / کمبود موجودی</div>
    <div class="kpi-val" style="color:<?= (count($outOfStock) + count($lowStock)) > 0 ? 'var(--danger)' : 'var(--success)' ?>">
      <?= toPersianDigits(count($outOfStock) + count($lowStock)) ?> کالا
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">
  <!-- Inventory Alerts -->
  <div class="card-box">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <h3 style="margin:0">وضعیت موجودی بحرانی و ناموجود</h3>
      <a href="/admin/products?stock=out" class="btn btn-outline btn-sm">مدیریت انبار</a>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th>کالا</th>
          <th>کد</th>
          <th>موجودی</th>
          <th>وضعیت</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (array_merge($outOfStock, $lowStock) as $sp): ?>
        <tr>
          <td><a href="/admin/products/edit/<?= (int)$sp['id'] ?>" style="font-weight:700"><?= e($sp['title_fa']) ?></a></td>
          <td class="en-font"><?= e($sp['sku']) ?></td>
          <td><strong><?= toPersianDigits((int)$sp['stock']) ?></strong></td>
          <td>
            <?php if ((int)$sp['stock'] <= 0): ?>
              <span class="badge-danger">ناموجود</span>
            <?php else: ?>
              <span class="badge-info">رو به اتمام</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($outOfStock) && empty($lowStock)): ?>
          <tr><td colspan="4" class="text-center muted">همه کالاها موجودی کافی دارند.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Recent Notifications -->
  <div class="card-box">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <h3 style="margin:0">آخرین پیام‌ها و هشدارهای سیستم</h3>
      <a href="/admin/notifications" class="btn btn-outline btn-sm">همه پیام‌ها</a>
    </div>
    <?php foreach (array_slice($notifications, 0, 6) as $n): ?>
      <div style="padding:12px;border:1px solid var(--border);margin-bottom:10px;background:<?= (int)$n['is_read'] === 0 ? '#fafafa' : '#fff' ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
          <strong style="font-size:13px"><?= e($n['title']) ?></strong>
          <span class="<?= (int)$n['sms_sent'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
            <?= (int)$n['sms_sent'] === 1 ? 'SMS ارسال شد' : 'اعلان پنل' ?>
          </span>
        </div>
        <div class="muted" style="font-size:12px"><?= e($n['message']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Recent Orders -->
<div class="card-box mt-3">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h3 style="margin:0">آخرین سفارش‌های ثبت‌شده</h3>
    <a href="/admin/orders" class="btn btn-outline btn-sm">مشاهده همه سفارش‌ها</a>
  </div>
  <table class="data-table">
    <thead>
      <tr>
        <th>کد سفارش</th>
        <th>مشتری</th>
        <th>روش ارسال</th>
        <th>مبلغ کل</th>
        <th>یادداشت</th>
        <th>وضعیت</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (array_slice($orders, 0, 8) as $o): $st = orderStatusLabel($o['status']); ?>
      <tr>
        <td class="en-font"><strong><?= e($o['order_code']) ?></strong></td>
        <td><?= e($o['customer_name']) ?> <span class="muted" dir="ltr">(<?= e($o['customer_mobile']) ?>)</span></td>
        <td><?= e($o['shipping_title']) ?></td>
        <td><strong><?= formatPrice((int)$o['total_amount']) ?></strong></td>
        <td style="max-width:220px;font-size:12px"><?= e($o['customer_note'] ?: '—') ?></td>
        <td><span class="<?= e($st['class']) ?>"><?= e($st['label']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
