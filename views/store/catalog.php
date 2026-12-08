<div class="container">
  <div class="page-header">
    <div class="breadcrumb">
      <a href="/">خانه</a> /
      <a href="/shop">فروشگاه</a>
      <?php if ($activeCategory): ?>
        / <span><?= e($activeCategory['name_fa']) ?></span>
      <?php endif; ?>
    </div>
    <h1 class="page-title">
      <?php if ($activeCategory): ?>
        <?= e($activeCategory['name_fa']) ?>
      <?php elseif ($q !== ''): ?>
        نتایج جستجو برای «<?= e($q) ?>»
      <?php elseif ($newOnly): ?>
        جدیدترین‌های لیدیلند۸۶۶
      <?php else: ?>
        برای هر حرکتِ تو
      <?php endif; ?>
    </h1>
    <p class="page-desc">طراحی ساده، عملکرد بی‌مرز. پوشاک ورزشی و روزمره با پالت خالص سفید و مشکی.</p>

    <div class="pill-row">
      <a href="/shop" class="pill <?= !$activeCategory ? 'is-active' : '' ?>">همه محصولات</a>
      <?php foreach ($categoryTree as $cat):
        $isRootSelected = ($selectedRootId !== null && $selectedRootId === (int)$cat['id']);
      ?>
        <a href="/category/<?= e($cat['slug']) ?>" class="pill <?= $isRootSelected ? 'is-active' : '' ?>"><?= e($cat['name_fa']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="catalog-layout">
    <!-- Filter Sidebar -->
    <aside class="filter-sidebar" aria-label="فیلتر محصولات">
      <form action="/shop" method="get" id="catalogFilterForm">
        <?php if ($activeCategory): ?>
          <input type="hidden" name="category" value="<?= e($activeCategory['slug']) ?>">
        <?php endif; ?>

        <div class="filter-group">
          <h3>جستجو در محصولات</h3>
          <input type="search" id="catalogSearchQ" name="q" class="form-control" value="<?= e($q) ?>" placeholder="نام محصول، رنگ، کد…" style="height:38px;font-size:13px">
        </div>

        <div class="filter-group">
          <h3>دسته‌بندی‌ها</h3>
          <ul class="cat-tree-list">
            <li>
              <a href="/shop" class="cat-tree-item <?= !$activeCategory ? 'is-active' : '' ?>">همه دسته‌بندی‌ها</a>
            </li>
            <?php foreach ($categoryTree as $cat):
              $isRootSelected = ($selectedRootId !== null && $selectedRootId === (int)$cat['id']);
              $isCatActive = ($activeCategory && (int)$activeCategory['id'] === (int)$cat['id']);
            ?>
              <li>
                <a href="/category/<?= e($cat['slug']) ?>" class="cat-tree-item <?= $isCatActive ? 'is-active' : '' ?>">
                  <span><?= e($cat['name_fa']) ?></span>
                  <?php if (!empty($cat['children'])): ?>
                    <span style="font-size:11px;opacity:.65"><?= $isRootSelected ? '▾' : '‹' ?></span>
                  <?php endif; ?>
                </a>
                <?php if (!empty($cat['children']) && $isRootSelected): ?>
                  <ul class="cat-sub-group">
                    <?php foreach ($cat['children'] as $sub): ?>
                      <li>
                        <a href="/category/<?= e($sub['slug']) ?>" class="cat-sub-item <?= ($activeCategory && (int)$activeCategory['id'] === (int)$sub['id']) ? 'is-active' : '' ?>">
                          — <?= e($sub['name_fa']) ?>
                        </a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="filter-group">
          <h3>محدوده قیمت (تومان)</h3>
          <?php
            $curMin = $minPrice !== null ? $minPrice : $globalMinPrice;
            $curMax = $maxPrice !== null ? $maxPrice : $globalMaxPrice;
          ?>
          <div class="price-range-boxes">
            <div class="price-box">
              <span>حداقل</span>
              <input type="number" id="filterMinPrice" name="min_price" class="form-control" style="height:32px;padding:0 6px;font-size:12px" dir="ltr" min="0" step="10000" value="<?= $minPrice !== null ? (int)$minPrice : '' ?>" placeholder="<?= (int)$globalMinPrice ?>">
            </div>
            <div class="price-box">
              <span>حداکثر</span>
              <input type="number" id="filterMaxPrice" name="max_price" class="form-control" style="height:32px;padding:0 6px;font-size:12px" dir="ltr" min="0" step="10000" value="<?= $maxPrice !== null ? (int)$maxPrice : '' ?>" placeholder="<?= (int)$globalMaxPrice ?>">
            </div>
          </div>

          <div class="dual-range-wrap">
            <div class="dual-range-track"></div>
            <div class="dual-range-fill" id="dualRangeFill"></div>
            <input type="range" id="rangeMinPrice" aria-label="حداقل قیمت" min="<?= (int)$globalMinPrice ?>" max="<?= (int)$globalMaxPrice ?>" step="10000" value="<?= (int)$curMin ?>">
            <input type="range" id="rangeMaxPrice" aria-label="حداکثر قیمت" min="<?= (int)$globalMinPrice ?>" max="<?= (int)$globalMaxPrice ?>" step="10000" value="<?= (int)$curMax ?>">
          </div>

          <div id="priceRangeSummary" class="muted" style="font-size:11px;margin-top:6px;display:flex;justify-content:space-between;font-variant-numeric:tabular-nums">
            <span><?= formatPrice($curMin) ?></span>
            <span><?= formatPrice($curMax) ?></span>
          </div>
        </div>

        <div class="filter-group">
          <h3>رنگ</h3>
          <select id="catalogFilterColor" name="color" class="form-control" style="height:38px;font-size:13px">
            <option value="">همه رنگ‌ها</option>
            <?php foreach ($availableColors ?? [] as $col): ?>
              <option value="<?= e($col) ?>" <?= $colorFilter === $col ? 'selected' : '' ?>><?= e($col) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <h3>سایز</h3>
          <select id="catalogFilterSize" name="size" class="form-control" style="height:38px;font-size:13px">
            <option value="">همه سایزها</option>
            <?php foreach (['S', 'M', 'L', 'XL', 'Free'] as $sz): ?>
              <option value="<?= e($sz) ?>" <?= $sizeFilter === $sz ? 'selected' : '' ?>><?= e($sz) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label class="filter-check">
            <input type="checkbox" name="in_stock" value="1" <?= $inStockOnly ? 'checked' : '' ?>>
            <span>فقط کالاهای موجود</span>
          </label>
          <label class="filter-check" style="margin-bottom:0">
            <input type="checkbox" name="new" value="1" <?= $newOnly ? 'checked' : '' ?>>
            <span>فقط تازه‌های هفته</span>
          </label>
        </div>

        <input type="hidden" name="sort" id="catalogSortHidden" value="<?= e($sort) ?>">

        <div style="display:grid;gap:8px">
          <button type="submit" class="btn btn-dark btn-full">اعمال فیلترها</button>
          <a href="/shop" class="btn btn-outline btn-full">پاک کردن فیلترها</a>
        </div>
      </form>
    </aside>

    <!-- Results Column -->
    <div>
      <div class="catalog-topbar">
        <span style="font-variant-numeric:tabular-nums"><?= toPersianDigits(count($filtered)) ?> محصول</span>
        <select id="catalogFilterSort" class="sort-select" aria-label="مرتب‌سازی">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>مرتب‌سازی: جدیدترین</option>
          <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>پرفروش‌ترین</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>ارزان‌ترین</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>گران‌ترین</option>
        </select>
      </div>

      <?php if (empty($filtered)): ?>
        <div class="card-box text-center" style="padding:48px 20px">
          <h3 style="margin:0 0 8px">محصولی با این فیلترها پیدا نشد</h3>
          <p class="muted" style="margin:0 0 18px">فیلترها را تغییر دهید یا جستجوی دیگری امتحان کنید.</p>
          <a href="/shop" class="btn btn-dark">مشاهده همه محصولات ←</a>
        </div>
      <?php else: ?>
        <div class="product-grid product-grid--3">
          <?php foreach ($filtered as $p): ?>
            <?php require BASE_PATH . '/views/store/_product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function () {
  const sortEl = document.getElementById('catalogFilterSort');
  const sortHidden = document.getElementById('catalogSortHidden');
  const filterForm = document.getElementById('catalogFilterForm');
  if (sortEl && sortHidden && filterForm) {
    sortEl.addEventListener('change', function () {
      sortHidden.value = sortEl.value;
      filterForm.submit();
    });
  }

  const rMin = document.getElementById('rangeMinPrice');
  const rMax = document.getElementById('rangeMaxPrice');
  const iMin = document.getElementById('filterMinPrice');
  const iMax = document.getElementById('filterMaxPrice');
  const fill = document.getElementById('dualRangeFill');
  const sum  = document.getElementById('priceRangeSummary');
  if (!rMin || !rMax || !iMin || !iMax) return;

  const minBound = parseInt(rMin.min || '0', 10);
  const maxBound = Math.max(minBound + 1, parseInt(rMin.max || '100', 10));
  const fmt = n => Number(n).toLocaleString('en-US').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) + ' تومان';

  function updateTrack(v1, v2) {
    if (!fill) return;
    const p1 = ((v1 - minBound) / (maxBound - minBound)) * 100;
    const p2 = ((v2 - minBound) / (maxBound - minBound)) * 100;
    fill.style.left = Math.max(0, Math.min(100, p1)) + '%';
    fill.style.width = Math.max(0, Math.min(100, p2 - p1)) + '%';
  }

  function syncFromRange() {
    let v1 = parseInt(rMin.value, 10);
    let v2 = parseInt(rMax.value, 10);
    if (v1 > v2) {
      const tmp = v1; v1 = v2; v2 = tmp;
    }
    iMin.value = v1;
    iMax.value = v2;
    updateTrack(v1, v2);
    if (sum) sum.innerHTML = '<span>' + fmt(v1) + '</span><span>' + fmt(v2) + '</span>';
  }

  updateTrack(parseInt(rMin.value, 10), parseInt(rMax.value, 10));
  rMin.addEventListener('input', syncFromRange);
  rMax.addEventListener('input', syncFromRange);
  iMin.addEventListener('input', () => {
    if (iMin.value !== '') {
      rMin.value = iMin.value;
      updateTrack(parseInt(rMin.value, 10), parseInt(rMax.value, 10));
    }
  });
  iMax.addEventListener('input', () => {
    if (iMax.value !== '') {
      rMax.value = iMax.value;
      updateTrack(parseInt(rMin.value, 10), parseInt(rMax.value, 10));
    }
  });
})();
</script>
