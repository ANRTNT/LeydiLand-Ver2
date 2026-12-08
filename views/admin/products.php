<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div>
    <h1 style="margin:0;font-size:22px;font-weight:800">مدیریت محصولات و کنترل موجودی (<?= toPersianDigits(count($products)) ?>)</h1>
    <span class="muted" style="font-size:12px">ردیابی موجودی سایزها، وضعیت ناموجود و افزودن محصولات جدید هفتگی</span>
  </div>
  <a href="/admin/products/new" class="btn btn-dark">+ افزودن محصول جدید</a>
</div>

<div class="card-box mb-3" style="padding:16px">
  <form action="/admin/products" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="text" name="q" class="form-control" style="max-width:260px" placeholder="جستجو نام یا کد کالا..." value="<?= e($q) ?>">
    <select name="stock" class="form-control" style="max-width:200px">
      <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>همه وضعیت‌های موجودی</option>
      <option value="in" <?= $filter === 'in' ? 'selected' : '' ?>>فقط موجود</option>
      <option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>رو به اتمام (≤ <?= toPersianDigits($lowThreshold) ?>)</option>
      <option value="out" <?= $filter === 'out' ? 'selected' : '' ?>>ناموجود (۰)</option>
    </select>
    <button type="submit" class="btn btn-dark btn-sm">فیلتر</button>
    <a href="/admin/products" class="btn btn-outline btn-sm">همه</a>
  </form>
</div>

<div class="card-box" style="padding:0;overflow-x:auto">
  <table class="data-table">
    <thead>
      <tr>
        <th>تصویر</th>
        <th>عنوان محصول</th>
        <th>دسته‌بندی</th>
        <th>قیمت</th>
        <th>موجودی کل و سایزها</th>
        <th>وضعیت</th>
        <th>عملیات</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p):
        $st = (int)$p['stock'];
        $sizes = parseProductSizes($p);
      ?>
      <tr>
        <td><img src="<?= e($p['main_image']) ?>" alt="" style="width:46px;height:56px;object-fit:contain;border:1px solid var(--border);background:#fff"></td>
        <td>
          <strong><?= e($p['title_fa']) ?></strong>
          <div class="muted en-font" style="font-size:11px"><?= e($p['sku']) ?> • <?= e($p['title_en'] ?? '') ?></div>
        </td>
        <td><?= e($catMap[(int)$p['category_id']] ?? '—') ?></td>
        <td>
          <?php $pr = getEffectiveProductPricing($p); ?>
          <?php if ($pr['has_discount']): ?>
            <div class="muted" style="text-decoration:line-through;font-size:11px"><?= formatPrice((int)$p['price']) ?></div>
            <strong><?= formatPrice($pr['effective_price']) ?></strong>
            <?php if ($pr['discount_end_at']): ?>
              <div class="muted" style="font-size:10px" dir="ltr">تا <?= e($pr['discount_end_at']) ?></div>
            <?php endif; ?>
          <?php else: ?>
            <strong><?= formatPrice((int)$p['price']) ?></strong>
          <?php endif; ?>
        </td>
        <td>
          <strong><?= toPersianDigits($st) ?> عدد</strong>
          <?php if ($sizes): ?>
            <div class="muted en-font" style="font-size:11px">
              <?php foreach ($sizes as $sK => $sV): ?>
                <?= e($sK) ?>:<?= (int)$sV ?> &nbsp;
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($st <= 0): ?>
            <span class="badge-danger">ناموجود</span>
          <?php elseif ($st <= $lowThreshold): ?>
            <span class="badge-info">کمبود موجودی</span>
          <?php else: ?>
            <span class="badge-success">موجود</span>
          <?php endif; ?>
        </td>
        <td>
          <div style="display:flex;gap:6px">
            <a href="/admin/products/edit/<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">ویرایش</a>
            <form action="/admin/products/delete/<?= (int)$p['id'] ?>" method="post" onsubmit="return confirm('این محصول حذف شود؟')">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#991b1b">حذف</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
