<h1 style="margin:0 0 20px;font-size:22px;font-weight:800">مدیریت سفارش‌ها (<?= toPersianDigits(count($orders)) ?>)</h1>

<?php foreach ($orders as $o): $st = orderStatusLabel($o['status']); ?>
<div class="card-box mb-3">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding-bottom:12px;border-bottom:1px solid var(--border)">
    <div>
      <strong class="en-font" style="font-size:16px"><?= e($o['order_code']) ?></strong>
      <span style="margin-right:10px;font-weight:700"><?= e($o['customer_name']) ?></span>
      <span class="muted" dir="ltr"><?= e($o['customer_mobile']) ?></span>
      <span class="muted" style="margin-right:10px;font-size:12px"><?= formatGregorianToSimpleJalali($o['created_at']) ?></span>
    </div>

    <form action="/admin/orders/status" method="post" style="display:flex;gap:8px;align-items:center">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
      <select name="status" class="form-control" style="min-height:36px;padding:4px 10px;width:auto">
        <?php foreach (['pending' => 'در انتظار تایید', 'processing' => 'در حال آماده‌سازی', 'shipped' => 'ارسال شده', 'delivered' => 'تحویل داده شده', 'cancelled' => 'لغو شده'] as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-dark btn-sm">ثبت وضعیت</button>
    </form>
  </div>

  <div style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:18px;margin-top:14px">
    <div>
      <strong style="font-size:13px">اقلام سفارش:</strong>
      <ul style="margin:6px 0;padding-right:18px;font-size:13px">
        <?php foreach ($o['items'] as $oi): ?>
          <li><?= e($oi['product_title']) ?> (<?= !empty($oi['color']) ? 'رنگ ' . e($oi['color']) . '، ' : '' ?>سایز <?= e($oi['size'] ?: 'فری') ?> × <?= toPersianDigits($oi['quantity']) ?>) — <strong><?= formatPrice((int)$oi['line_total']) ?></strong></li>
        <?php endforeach; ?>
      </ul>
      <?php if (!empty($o['customer_note'])): ?>
        <div class="alert alert-warning" style="margin:10px 0 0;padding:10px 12px">
          <strong>یادداشت مشتری:</strong> <?= e($o['customer_note']) ?>
        </div>
      <?php endif; ?>
    </div>

    <div style="font-size:13px;background:var(--surface);padding:12px;border:1px solid var(--border)">
      <div><strong>روش ارسال:</strong> <?= e($o['shipping_title']) ?> (<?= formatPrice((int)$o['shipping_cost']) ?>)</div>
      <div class="mt-1"><strong>نشانی:</strong> <?= e($o['province']) ?>، <?= e($o['city']) ?> — <?= e($o['address']) ?></div>
      <?php if (!empty($o['postal_code'])): ?>
        <div class="mt-1"><strong>کد پستی:</strong> <span dir="ltr"><?= e($o['postal_code']) ?></span></div>
      <?php endif; ?>
      <div class="mt-2" style="font-size:15px"><strong>مبلغ کل: <?= formatPrice((int)$o['total_amount']) ?></strong></div>
    </div>
  </div>
</div>
<?php endforeach; ?>
