<?php
$isEdit = $product !== null;
$sizes = $isEdit ? parseProductSizes($product) : ['S' => 5, 'M' => 5, 'L' => 5, 'XL' => 3];
$gallery = $isEdit ? (json_decode((string)($product['gallery_json'] ?? '[]'), true) ?: []) : [];
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <h1 style="margin:0;font-size:22px;font-weight:800"><?= $isEdit ? 'ویرایش محصول' : 'افزودن محصول جدید' ?></h1>
  <a href="/admin/products" class="btn btn-outline btn-sm">بازگشت به لیست محصولات</a>
</div>

<form action="/admin/products/save" method="post" enctype="multipart/form-data" class="card-box">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="form-field">
      <label class="form-label">نام فارسی محصول (برای سئو و ویترین) *</label>
      <input type="text" name="title_fa" class="form-control" required value="<?= e($product['title_fa'] ?? '') ?>" placeholder="مثال: لگ فاق بلند اسپورت مشکی">
    </div>
    <div class="form-field">
      <label class="form-label">نام انگلیسی محصول (سئو گوگل)</label>
      <input type="text" name="title_en" class="form-control" dir="ltr" value="<?= e($product['title_en'] ?? '') ?>" placeholder="e.g. High-Waist Sport Legging">
    </div>

    <div class="form-field">
      <label class="form-label">دسته‌بندی / زیرشاخه *</label>
      <select name="category_id" class="form-control" required>
        <?php foreach ($categoryTree as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)$product['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
            <?= e($cat['name_fa']) ?> (<?= e($cat['name_en'] ?? '') ?>)
          </option>
          <?php foreach ($cat['children'] ?? [] as $sub): ?>
            <option value="<?= (int)$sub['id'] ?>" <?= ($isEdit && (int)$product['category_id'] === (int)$sub['id']) ? 'selected' : '' ?>>
              &nbsp;&nbsp;↳ <?= e($sub['name_fa']) ?>
            </option>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field">
      <label class="form-label">کد کالا (SKU)</label>
      <input type="text" name="sku" class="form-control" dir="ltr" value="<?= e($product['sku'] ?? '') ?>" placeholder="خالی بگذارید تا خودکار ساخته شود">
    </div>

    <div class="form-field">
      <label class="form-label">قیمت اصلی (تومان) *</label>
      <input type="number" name="price" class="form-control" dir="ltr" required value="<?= e((string)($product['price'] ?? '')) ?>" placeholder="980000">
    </div>
    <div class="form-field">
      <label class="form-label">قیمت با تخفیف (اختیاری - تومان)</label>
      <input type="number" name="discount_price" class="form-control" dir="ltr" value="<?= e((string)($product['discount_price'] ?? '')) ?>" placeholder="خالی = بدون تخفیف">
    </div>
  </div>

  <!-- Timed Discount Settings (Hourly / Daily / Date Range) -->
  <?php
    $dMode = $product['discount_mode'] ?? 'permanent';
    $dStartVal = !empty($product['discount_start_at']) ? date('Y-m-d\TH:i', strtotime($product['discount_start_at'])) : '';
    $dEndVal   = !empty($product['discount_end_at']) ? date('Y-m-d\TH:i', strtotime($product['discount_end_at'])) : '';
  ?>
  <div style="border:1px solid var(--border);padding:16px;margin-bottom:16px;background:var(--surface)">
    <strong style="display:block;margin-bottom:10px">زمان‌بندی تخفیف (ساعتی، روزی یا تاریخی)</strong>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:end">
      <div class="form-field" style="margin-bottom:0">
        <label class="form-label">نوع تخفیف</label>
        <select name="discount_mode" id="discountModeSelect" class="form-control" onchange="toggleDiscountFields()">
          <option value="permanent" <?= $dMode === 'permanent' ? 'selected' : '' ?>>دائمی (بدون محدودیت زمانی)</option>
          <option value="hourly" <?= $dMode === 'hourly' ? 'selected' : '' ?>>تخفیف ساعتی (شروع از الان)</option>
          <option value="daily" <?= $dMode === 'daily' ? 'selected' : '' ?>>تخفیف روزی (شروع از الان)</option>
          <option value="date_range" <?= $dMode === 'date_range' ? 'selected' : '' ?>>بازه تاریخی دلخواه (شروع و پایان دقیق)</option>
        </select>
      </div>

      <div id="discHourlyBox" style="display:none">
        <label class="form-label">مدت تخفیف (تعداد ساعت)</label>
        <input type="number" min="1" max="720" name="discount_hours" class="form-control" dir="ltr" value="6" placeholder="مثلا ۶ ساعت">
      </div>

      <div id="discDailyBox" style="display:none">
        <label class="form-label">مدت تخفیف (تعداد روز)</label>
        <input type="number" min="1" max="365" name="discount_days" class="form-control" dir="ltr" value="3" placeholder="مثلا ۳ روز">
      </div>
    </div>

    <div id="discDateRangeBox" style="display:none;grid-template-columns:1fr 1fr;gap:14px;margin-top:12px">
      <div class="form-field" style="margin-bottom:0">
        <label class="form-label">تاریخ و ساعت شروع</label>
        <input type="datetime-local" name="discount_start_at" class="form-control" dir="ltr" value="<?= e($dStartVal) ?>">
      </div>
      <div class="form-field" style="margin-bottom:0">
        <label class="form-label">تاریخ و ساعت پایان</label>
        <input type="datetime-local" name="discount_end_at" class="form-control" dir="ltr" value="<?= e($dEndVal) ?>">
      </div>
    </div>
    <?php if (!empty($product['discount_end_at'])): ?>
      <div class="muted" style="font-size:12px;margin-top:8px">
        پایان تخفیف فعلی ثبت‌شده: <span dir="ltr"><?= e($product['discount_end_at']) ?></span>
      </div>
    <?php endif; ?>
  </div>
  <script>
    function toggleDiscountFields() {
      const m = document.getElementById('discountModeSelect').value;
      document.getElementById('discHourlyBox').style.display = (m === 'hourly') ? 'block' : 'none';
      document.getElementById('discDailyBox').style.display = (m === 'daily') ? 'block' : 'none';
      document.getElementById('discDateRangeBox').style.display = (m === 'date_range') ? 'grid' : 'none';
    }
    toggleDiscountFields();
  </script>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

    <div class="form-field">
      <label class="form-label">رنگ‌های قابل انتخاب (با کاما یا «،» جدا کنید)</label>
      <input type="text" name="color_fa" class="form-control" value="<?= e($product['color_fa'] ?? 'مشکی، سفید خالص، ذغالی') ?>" placeholder="مثال: مشکی، سفید، طوسی">
    </div>
    <div class="form-field">
      <label class="form-label">جنس پارچه</label>
      <input type="text" name="fabric" class="form-control" value="<?= e($product['fabric'] ?? 'نخ پنبه / پلی‌آمید ورزشی') ?>">
    </div>
  </div>

  <!-- Per-Size Stock Matrix -->
  <div style="border:1px solid var(--border);padding:16px;margin-block:16px;background:var(--surface)">
    <strong style="display:block;margin-bottom:10px">مدیریت تعداد موجودی بر اساس سایز (مجموع کل خودکار محاسبه می‌شود)</strong>
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px">
      <?php foreach (['S', 'M', 'L', 'XL', 'Free'] as $sz): ?>
        <div>
          <label class="form-label en-font"><?= e($sz) ?></label>
          <input type="number" min="0" name="size_qty[<?= e($sz) ?>]" class="form-control" dir="ltr" value="<?= isset($sizes[$sz]) ? (int)$sizes[$sz] : '' ?>" placeholder="0">
        </div>
      <?php endforeach; ?>
    </div>
    <span class="muted" style="font-size:12px;display:block;margin-top:8px">اگر همه سایزها را ۰ بگذارید، کالا به صورت «ناموجود» نمایش داده شده و اعلان پیامکی ارسال می‌شود.</span>
  </div>

  <!-- Studio Main Photo & Multiple Gallery Photos -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
    <div style="border:1px solid var(--border);padding:16px">
      <label class="form-label">تصویر اصلی ویترین (بکگراند سفید استودیو)</label>
      <?php if ($isEdit && !empty($product['main_image'])): ?>
        <img src="<?= e($product['main_image']) ?>" alt="" style="width:110px;height:130px;object-fit:contain;border:1px solid var(--border);margin-bottom:10px;background:#fff">
      <?php endif; ?>
      <input type="file" name="main_image" accept="image/*" class="form-control">
    </div>

    <div style="border:1px solid var(--border);padding:16px">
      <label class="form-label">تصاویر بیشتر گالری داخل صفحه محصول (انتخاب چندتایی)</label>
      <?php if ($gallery): ?>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:10px">
          <?php foreach ($gallery as $gImg): ?>
            <label style="border:1px solid var(--border);padding:4px;text-align:center;font-size:11px;cursor:pointer">
              <img src="<?= e($gImg) ?>" alt="" style="width:64px;height:76px;object-fit:contain;background:#fff">
              <div><input type="checkbox" name="remove_gallery[]" value="<?= e($gImg) ?>"> حذف</div>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <input type="file" name="gallery_images[]" accept="image/*" multiple class="form-control">
    </div>
  </div>

  <div class="form-field">
    <label class="form-label">توضیحات کامل محصول</label>
    <textarea name="description" class="form-control"><?= e($product['description'] ?? '') ?></textarea>
  </div>

  <div style="display:flex;gap:20px;margin-bottom:20px;flex-wrap:wrap">
    <label><input type="checkbox" name="is_new" value="1" <?= (!$isEdit || !empty($product['is_new'])) ? 'checked' : '' ?>> نمایش در جدیدترین‌های هفته</label>
    <label><input type="checkbox" name="is_featured" value="1" <?= (!empty($product['is_featured'])) ? 'checked' : '' ?>> محصول ویژه صفحه اصلی</label>
    <label><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($product['is_active'])) ? 'checked' : '' ?>> فعال در فروشگاه</label>
  </div>

  <button type="submit" class="btn btn-dark"><?= $isEdit ? 'ذخیره تغییرات محصول' : 'ثبت و انتشار محصول' ?></button>
</form>
