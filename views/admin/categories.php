<h1 style="margin:0 0 20px;font-size:22px;font-weight:800">مدیریت دسته‌بندی‌ها و زیرشاخه‌ها</h1>

<div style="display:grid;grid-template-columns:0.9fr 1.1fr;gap:24px;align-items:start">
  <div class="card-box">
    <h3 style="margin-top:0">افزودن دسته‌بندی یا زیرشاخه جدید</h3>
    <form action="/admin/categories/save" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <div class="form-field">
        <label class="form-label">نام فارسی دسته‌بندی *</label>
        <input type="text" name="name_fa" class="form-control" required placeholder="مثال: لگ یا لگ کبریتی">
      </div>
      <div class="form-field">
        <label class="form-label">نام انگلیسی (برای سئو و آدرس)</label>
        <input type="text" name="name_en" class="form-control" dir="ltr" placeholder="e.g. Ribbed Leggings">
      </div>
      <div class="form-field">
        <label class="form-label">قرارگیری به عنوان زیرشاخه (اختیاری)</label>
        <select name="parent_id" class="form-control">
          <option value="">— دسته‌بندی اصلی (بدون والد) —</option>
          <?php foreach ($allCategories as $c): ?>
            <?php if (empty($c['parent_id'])): ?>
              <option value="<?= (int)$c['id'] ?>">زیرشاخه «<?= e($c['name_fa']) ?>»</option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label class="form-label">ترتیب نمایش</label>
        <input type="number" name="sort_order" class="form-control" dir="ltr" value="11">
      </div>
      <div class="form-field">
        <label class="form-label">توضیحات کوتاه سئو</label>
        <input type="text" name="description" class="form-control">
      </div>
      <button type="submit" class="btn btn-dark btn-block">افزودن دسته‌بندی</button>
    </form>
  </div>

  <div class="card-box">
    <h3 style="margin-top:0">ساختار درختی دسته‌بندی‌های فعلی</h3>
    <?php foreach ($categoryTree as $cat): ?>
      <div style="border:1px solid var(--border);padding:14px;margin-bottom:10px">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div>
            <strong><?= e($cat['name_fa']) ?></strong>
            <span class="muted en-font" style="font-size:11px">(<?= e($cat['name_en'] ?? '') ?>)</span>
          </div>
          <form action="/admin/categories/delete/<?= (int)$cat['id'] ?>" method="post" onsubmit="return confirm('دسته‌بندی حذف شود؟')">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#991b1b">حذف</button>
          </form>
        </div>
        <?php if (!empty($cat['children'])): ?>
          <div style="margin-top:10px;padding-right:18px;border-right:2px solid var(--border)">
            <?php foreach ($cat['children'] as $sub): ?>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;font-size:13px">
                <span>↳ <?= e($sub['name_fa']) ?> <span class="muted en-font" style="font-size:11px">(<?= e($sub['name_en'] ?? '') ?>)</span></span>
                <form action="/admin/categories/delete/<?= (int)$sub['id'] ?>" method="post" onsubmit="return confirm('زیرشاخه حذف شود؟')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <button type="submit" style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:12px">حذف</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
