/**
 * LeydiLand (لیدیلند) Frontend Interactive Script
 * Connects Monochrome Design UI to PHP JSON APIs
 */
(function () {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function toFaDigits(n) {
    return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
  }

  // Non-blocking Accessible Toast Notifications
  window.showToast = function (message, type = 'info') {
    const stack = document.getElementById('toastStack');
    if (!stack) return;
    const item = document.createElement('div');
    item.className = 'toast' + (type === 'error' ? ' toast-error' : '');
    item.setAttribute('role', 'status');
    item.style.display = 'flex';
    item.style.alignItems = 'center';
    item.style.gap = '12px';

    const textSpan = document.createElement('span');
    textSpan.textContent = message;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'بستن اعلان');
    closeBtn.textContent = '✕';
    closeBtn.style.cssText = 'background:none;border:none;color:inherit;cursor:pointer;padding:2px 4px;font-size:12px';
    closeBtn.addEventListener('click', () => item.remove());
    item.appendChild(textSpan);
    item.appendChild(closeBtn);
    stack.appendChild(item);
    setTimeout(() => item.remove(), 4200);
  };

  // Live Instant Header Search (/api/search)
  const searchInput = document.getElementById('headerSearchInput');
  const searchDropdown = document.getElementById('liveSearchDropdown');
  let searchTimer = null;

  if (searchInput && searchDropdown) {
    searchInput.addEventListener('input', function () {
      const q = this.value.trim();
      clearTimeout(searchTimer);
      if (!q) {
        searchDropdown.classList.remove('open');
        searchDropdown.innerHTML = '';
        return;
      }
      searchTimer = setTimeout(async () => {
        try {
          const res = await fetch('/api/search?q=' + encodeURIComponent(q));
          const data = await res.json();
          if (!data.items || data.items.length === 0) {
            searchDropdown.innerHTML = '<div style="padding:16px;text-align:center;color:#52525B;font-size:12.5px">محصولی یافت نشد</div>';
          } else {
            searchDropdown.innerHTML = data.items.map(it => `
              <a href="${it.url}" class="live-search-item">
                <img src="${it.image}" alt="${it.title_fa}" width="44" height="54">
                <div style="flex:1;min-width:0">
                  <div style="font-weight:700;font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${it.title_fa}</div>
                  <div style="font-size:12px;margin-top:3px;font-weight:600;font-variant-numeric:tabular-nums">
                    ${it.in_stock ? it.price_formatted : '<span style="color:#b91c1c">ناموجود</span>'}
                  </div>
                </div>
              </a>
            `).join('') + `<a href="/shop?q=${encodeURIComponent(q)}" style="display:block;padding:11px;text-align:center;font-weight:700;font-size:12.5px;background:#F5F5F4">مشاهده همه نتایج «${q}» ←</a>`;
          }
          searchDropdown.classList.add('open');
        } catch (e) {}
      }, 220);
    });

    document.addEventListener('click', (ev) => {
      if (!searchInput.contains(ev.target) && !searchDropdown.contains(ev.target)) {
        searchDropdown.classList.remove('open');
      }
    });
  }

  // Slide-over Cart Drawer
  const drawer = document.getElementById('cartDrawer');
  const backdrop = document.getElementById('drawerBackdrop');
  const openCartBtns = document.querySelectorAll('[data-open-cart]');
  const closeCartBtns = document.querySelectorAll('[data-close-cart]');

  window.openCartDrawer = async function () {
    await refreshCartDrawer();
    if (drawer && backdrop) {
      drawer.classList.add('open');
      drawer.setAttribute('aria-hidden', 'false');
      backdrop.classList.add('open');
      const closeBtn = drawer.querySelector('[data-close-cart]');
      if (closeBtn) closeBtn.focus();
    }
  };

  window.closeCartDrawer = function () {
    if (drawer && backdrop) {
      drawer.classList.remove('open');
      drawer.setAttribute('aria-hidden', 'true');
      backdrop.classList.remove('open');
    }
  };

  openCartBtns.forEach(b => b.addEventListener('click', window.openCartDrawer));
  closeCartBtns.forEach(b => b.addEventListener('click', window.closeCartDrawer));
  if (backdrop) backdrop.addEventListener('click', window.closeCartDrawer);

  // Close menus & drawer on Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      window.closeCartDrawer();
      if (searchDropdown) searchDropdown.classList.remove('open');
      document.querySelectorAll('.nav-dropdown.open, .user-menu-wrap.open').forEach(el => {
        el.classList.remove('open');
        const trig = el.querySelector('[aria-expanded]');
        if (trig) trig.setAttribute('aria-expanded', 'false');
      });
    }
  });

  // Touch/Keyboard click toggle support on nav & user dropdowns
  document.querySelectorAll('[data-dropdown-toggle]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      if (window.matchMedia('(hover: none)').matches || e.detail === 0) {
        e.preventDefault();
        const parent = btn.closest('.nav-dropdown, .user-menu-wrap');
        if (!parent) return;
        const willOpen = !parent.classList.contains('open');
        document.querySelectorAll('.nav-dropdown.open, .user-menu-wrap.open').forEach(el => el.classList.remove('open'));
        if (willOpen) parent.classList.add('open');
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      }
    });
  });

  window.refreshCartDrawer = async function () {
    const body = document.getElementById('drawerCartBody');
    const subtotalEl = document.getElementById('drawerCartSubtotal');
    const noteEl = document.getElementById('drawerCheckoutNote');
    const badges = document.querySelectorAll('.js-cart-count');
    try {
      const res = await fetch('/api/cart');
      const data = await res.json();
      badges.forEach(b => { b.textContent = toFaDigits(data.count); });
      if (subtotalEl) subtotalEl.textContent = data.subtotal_formatted;
      if (noteEl && noteEl.value === '' && data.note) noteEl.value = data.note;

      if (!body) return;
      if (!data.items || data.items.length === 0) {
        body.innerHTML = '<div style="text-align:center;padding:48px 16px;color:#52525B">سبد خرید شما در حال حاضر خالی است.</div>';
        return;
      }
      body.innerHTML = data.items.map(it => `
        <div style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--border);align-items:center">
          <img src="${it.image}" alt="${it.title_fa}" width="68" height="84" style="width:68px;height:84px;object-fit:cover;object-position:center top;background:var(--surface);flex-shrink:0">
          <div style="flex:1;min-width:0">
            <a href="${it.url}" style="font-weight:700;font-size:13px;display:block;margin-bottom:2px">${it.title_fa}</a>
            <div style="font-size:12px;color:#52525B;margin-bottom:4px">${it.color ? 'رنگ: ' + it.color + ' / ' : ''}${it.size ? 'سایز: ' + it.size : ''}</div>
            <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">${it.line_total_formatted}</div>
            <div style="display:flex;align-items:center;gap:10px;margin-top:6px">
              <div class="qty-box" style="margin-top:0">
                <button type="button" aria-label="افزایش تعداد" onclick="updateCartQty('${it.key}', ${Math.min(it.max_stock, it.qty + 1)})">+</button>
                <span>${toFaDigits(it.qty)}</span>
                <button type="button" aria-label="کاهش تعداد" onclick="updateCartQty('${it.key}', ${it.qty - 1})">−</button>
              </div>
              <button type="button" style="background:none;border:none;color:#b91c1c;font-size:12px;cursor:pointer;margin-right:auto" onclick="updateCartQty('${it.key}', 0)">حذف</button>
            </div>
          </div>
        </div>
      `).join('');
    } catch (e) {}
  };

  window.addToCart = async function (productId, size = '', qty = 1, color = '') {
    const fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('product_id', productId);
    fd.append('size', size);
    fd.append('color', color);
    fd.append('qty', qty);
    try {
      const res = await fetch('/api/cart/add', { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.ok) {
        window.showToast(data.message || 'خطا در افزودن به سبد خرید', 'error');
        return;
      }
      window.showToast('به سبد خرید اضافه شد');
      await window.openCartDrawer();
    } catch (e) {
      window.showToast('خطا در ارتباط با سرور', 'error');
    }
  };

  window.updateCartQty = async function (key, qty) {
    const fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('key', key);
    fd.append('qty', qty);
    await fetch('/api/cart/update', { method: 'POST', body: fd });
    if (window.location.pathname === '/cart') {
      window.location.reload();
      return;
    }
    await refreshCartDrawer();
  };

  // Auto-save persistent checkout note from drawer, cart, or checkout page
  document.querySelectorAll('.js-checkout-note').forEach(el => {
    let t = null;
    el.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(async () => {
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('note', el.value);
        await fetch('/api/cart/note', { method: 'POST', body: fd });
      }, 300);
    });
  });

  // Mobile Menu Drawer Toggle
  const mobileToggle = document.getElementById('mobileMenuToggle');
  const mobileMenu = document.getElementById('mobileNavPanel');
  if (mobileToggle && mobileMenu) {
    mobileToggle.addEventListener('click', () => {
      const willOpen = mobileMenu.hidden;
      mobileMenu.hidden = !willOpen;
      mobileToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  }

  // Footer Newsletter Form
  const newsletterForm = document.getElementById('newsletterForm');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      newsletterForm.reset();
      window.showToast('ثبت شد. ممنون از همراهی تو با لیدیلند۸۶۶!');
    });
  }

  // Wishlist Toggle
  window.toggleWishlist = async function (productId, btnEl) {
    const fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('product_id', productId);
    try {
      const res = await fetch('/api/wishlist/toggle', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok && btnEl) {
        btnEl.classList.toggle('is-active', !!data.added);
        const svg = btnEl.querySelector('svg');
        if (svg) {
          svg.setAttribute('fill', data.added ? 'currentColor' : 'none');
        } else {
          btnEl.textContent = data.added ? '♥' : '♡';
        }
        window.showToast(data.message || 'علاقه‌مندی‌ها به‌روزرسانی شد');
      }
    } catch (e) {}
  };

  // Live Timed Discount Countdowns
  function updateDiscountCountdowns() {
    const nowSec = Math.floor(Date.now() / 1000);
    document.querySelectorAll('[data-discount-end-ts]').forEach(el => {
      const endTs = parseInt(el.dataset.discountEndTs, 10);
      if (!endTs) return;
      const diff = endTs - nowSec;
      const out = el.querySelector('.js-timer-text') || el;
      if (diff <= 0) {
        out.textContent = 'پایان یافت';
        return;
      }
      const d = Math.floor(diff / 86400);
      const h = Math.floor((diff % 86400) / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      const pad = v => String(v).padStart(2, '0');
      const formatted = d > 0
        ? `${d} روز و ${pad(h)}:${pad(m)}:${pad(s)}`
        : `${pad(h)}:${pad(m)}:${pad(s)}`;
      out.textContent = toFaDigits(formatted);
    });
  }
  if (document.querySelector('[data-discount-end-ts]')) {
    updateDiscountCountdowns();
    setInterval(updateDiscountCountdowns, 1000);
  }
})();
