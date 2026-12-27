/* The Beauty — storefront interactions (vanilla JS, no build step) */
(function () {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const csrf = $('meta[name="csrf-token"]')?.content;
  const R = window.ROUTES || {};

  async function post(url, data) {
    const body = data instanceof FormData ? data : new URLSearchParams(data);
    const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body });
    const json = await res.json().catch(() => ({}));
    if (!res.ok && !json.message) json.message = json.errors ? Object.values(json.errors)[0][0] : 'Something went wrong. Please try again.';
    json._ok = res.ok;
    return json;
  }

  /* ---------- Toasts ---------- */
  const toastWrap = $('.toasts');
  function toast(msg, type = 'success') {
    if (!toastWrap || !msg) return;
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = `<span class="ti">${type === 'error' ? '!' : '✓'}</span><span></span>`;
    t.lastChild.textContent = msg;
    toastWrap.appendChild(t);
    setTimeout(() => { t.classList.add('hide'); setTimeout(() => t.remove(), 400); }, 3600);
  }
  window.toast = toast;
  $$('[data-flash]').forEach(el => toast(el.dataset.flash, el.dataset.type));

  /* ---------- Header ---------- */
  const header = $('.header');
  const toTop = $('.to-top');
  let lastY = 0;
  window.addEventListener('scroll', () => {
    const y = window.scrollY;
    header?.classList.toggle('is-scrolled', y > 40);
    toTop?.classList.toggle('show', y > 700);
    lastY = y;
  }, { passive: true });
  toTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

  /* ---------- Drawers ---------- */
  const overlay = $('.drawer-overlay');
  function openDrawer(el) { el?.classList.add('open'); overlay?.classList.add('open'); document.body.style.overflow = 'hidden'; }
  function closeDrawers() { $$('.drawer.open, .filters.open').forEach(d => d.classList.remove('open')); overlay?.classList.remove('open'); document.body.style.overflow = ''; }
  overlay?.addEventListener('click', closeDrawers);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeDrawers(); closeModal(); } });
  $$('[data-open]').forEach(b => b.addEventListener('click', e => { e.preventDefault(); const d = $(b.dataset.open); openDrawer(d); if (b.dataset.open === '#cartDrawer') loadCart(); }));
  $$('[data-close]').forEach(b => b.addEventListener('click', closeDrawers));
  $$('.mnav [data-sub]').forEach(b => b.addEventListener('click', () => b.closest('li').classList.toggle('open')));

  /* ---------- Live search ---------- */
  $$('.search').forEach(box => {
    const input = $('input', box), results = $('.search-results', box);
    let timer, ctrl;
    input?.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { results.classList.remove('open'); return; }
      timer = setTimeout(async () => {
        ctrl?.abort(); ctrl = new AbortController();
        try {
          const res = await fetch(R.suggest + '?q=' + encodeURIComponent(q), { signal: ctrl.signal, headers: { Accept: 'application/json' } });
          const d = await res.json();
          const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
          let html = '';
          if (d.products.length) html += `<div class="sr-group"><h6>Products</h6>${d.products.map(p => `<a class="sr-item" href="${p.url}"><img src="${p.image}" alt="" loading="lazy"><div><b>${esc(p.name)}</b><small>${esc(p.brand || '')}</small></div><span class="price">${p.price}</span></a>`).join('')}</div>`;
          if (d.categories.length || d.brands.length) html += `<div class="sr-group"><h6>Categories & brands</h6><div class="sr-chips">${[...d.categories, ...d.brands].map(c => `<a href="${c.url}">${esc(c.name)}</a>`).join('')}</div></div>`;
          html += d.products.length ? `<a class="sr-all" href="${d.all}">View all results →</a>` : `<div class="sr-group muted">No matches for “${esc(q)}”. Try another keyword.</div>`;
          results.innerHTML = html;
          results.classList.add('open');
        } catch (e) { /* aborted */ }
      }, 220);
    });
    document.addEventListener('click', e => { if (!box.contains(e.target)) results?.classList.remove('open'); });
  });

  /* ---------- Hero slider ---------- */
  $$('.hero').forEach(hero => {
    const slides = $$('.slide', hero), dots = $$('.hero-dots button', hero), bar = $('.hero-progress', hero);
    if (slides.length < 2) { slides[0]?.classList.add('active'); return; }
    let i = 0, timer;
    const go = n => {
      slides[i].classList.remove('active'); dots[i]?.classList.remove('active');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('active'); dots[i]?.classList.add('active');
      if (bar) { bar.classList.remove('run'); void bar.offsetWidth; bar.classList.add('run'); }
      clearTimeout(timer); timer = setTimeout(() => go(i + 1), 6000);
    };
    dots.forEach((d, n) => d.addEventListener('click', () => go(n)));
    $('.hero-arrow.prev', hero)?.addEventListener('click', () => go(i - 1));
    $('.hero-arrow.next', hero)?.addEventListener('click', () => go(i + 1));
    let sx = null;
    hero.addEventListener('touchstart', e => sx = e.touches[0].clientX, { passive: true });
    hero.addEventListener('touchend', e => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1)); sx = null; });
    go(0);
  });

  /* ---------- Carousels ---------- */
  $$('.carousel').forEach(c => {
    const track = $('.carousel-track', c), prev = $('.car-btn.prev', c), next = $('.car-btn.next', c);
    if (!track) return;
    const update = () => {
      if (prev) prev.disabled = track.scrollLeft < 10;
      if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 10;
    };
    const step = () => track.clientWidth * .8;
    prev?.addEventListener('click', () => track.scrollBy({ left: -step() }));
    next?.addEventListener('click', () => track.scrollBy({ left: step() }));
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  /* ---------- Reveal on scroll ---------- */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .12, rootMargin: '0px 0px -40px 0px' });
    $$('.reveal').forEach(el => io.observe(el));
    $$('[data-stagger]').forEach(g => $$(':scope > *', g).forEach((el, n) => { el.classList.add('reveal'); el.style.setProperty('--d', (n % 6) * 0.08 + 's'); io.observe(el); }));
  } else $$('.reveal').forEach(el => el.classList.add('in'));

  /* ---------- Cart ---------- */
  const cartDrawer = $('#cartDrawer');
  function setCount(n) {
    $$('[data-cart-count]').forEach(b => { b.textContent = n; b.hidden = !n; b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); });
  }
  function renderCart(d) {
    if (!d || d.html === undefined) return;
    const body = $('#cartDrawerBody'); if (body) body.innerHTML = d.html;
    setCount(d.count);
    $$('[data-cart-subtotal]').forEach(e => e.textContent = d.subtotal);
    $$('[data-cart-total]').forEach(e => e.textContent = d.total);
    const foot = $('#cartDrawerFoot'); if (foot) foot.hidden = !d.count;
  }
  async function loadCart() {
    const res = await fetch(R.cartDrawer, { headers: { Accept: 'application/json' } });
    renderCart(await res.json());
  }
  window.loadCart = loadCart;

  document.addEventListener('submit', async e => {
    const f = e.target;
    if (f.matches('[data-add-to-cart]')) {
      e.preventDefault();
      const btn = e.submitter || $('button[type=submit]', f);
      const fd = new FormData(f);
      if (btn?.name) fd.append(btn.name, btn.value);
      if (f.dataset.variable && !fd.get('variation_id')) { toast('Please select your options first.', 'error'); return; }
      btn?.classList.add('is-loading');
      const d = await post(R.cartAdd, fd);
      btn?.classList.remove('is-loading');
      if (d.redirect) { location.href = d.redirect; return; }
      if (!d._ok) { toast(d.message, 'error'); return; }
      renderCart(d);
      closeModal();
      openDrawer(cartDrawer);
      toast(d.message);
    }
    if (f.matches('[data-newsletter]')) {
      e.preventDefault();
      const btn = $('button', f); btn.classList.add('is-loading');
      const d = await post(f.action, new FormData(f));
      btn.classList.remove('is-loading');
      toast(d.message, d._ok ? 'success' : 'error');
      if (d._ok) f.reset();
    }
  });

  document.addEventListener('click', async e => {
    const upd = e.target.closest('[data-cart-qty]');
    if (upd) {
      const line = upd.closest('[data-key]'); const input = $('input', line);
      const qty = Math.max(0, parseInt(input.value || 0) + parseInt(upd.dataset.cartQty));
      input.value = qty;
      const d = await post(R.cartUpdate, { key: line.dataset.key, qty });
      if (line.closest('.cart-table')) location.reload(); else renderCart(d);
    }
    const rm = e.target.closest('[data-cart-remove]');
    if (rm) {
      e.preventDefault();
      const line = rm.closest('[data-key]');
      line.style.opacity = .4;
      const d = await post(R.cartRemove, { key: line.dataset.key });
      if (line.closest('.cart-table')) location.reload(); else renderCart(d);
    }
    const w = e.target.closest('[data-wishlist]');
    if (w) {
      e.preventDefault();
      const d = await post(R.wishlist, { product_id: w.dataset.wishlist });
      $$(`[data-wishlist="${w.dataset.wishlist}"]`).forEach(b => b.classList.toggle('active', d.added));
      $$('[data-wish-count]').forEach(b => { b.textContent = d.count; b.hidden = !d.count; });
      toast(d.added ? 'Saved to your wishlist ♥' : 'Removed from wishlist');
    }
    const qv = e.target.closest('[data-quick-view]');
    if (qv) { e.preventDefault(); openQuickView(qv.dataset.quickView); }
    const st = e.target.closest('.seo-text [data-toggle]');
    if (st) { const box = st.closest('.seo-text'); box.classList.toggle('open'); st.textContent = box.classList.contains('open') ? 'Read less' : 'Read more'; }
  });

  /* Qty steppers on product page */
  document.addEventListener('click', e => {
    const b = e.target.closest('.qty [data-step]');
    if (!b || b.closest('[data-key]')) return;
    const input = $('input', b.closest('.qty'));
    const max = parseInt(input.max) || 99;
    input.value = Math.min(max, Math.max(1, (parseInt(input.value) || 1) + parseInt(b.dataset.step)));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- Quick view ---------- */
  const modal = $('#quickView');
  async function openQuickView(url) {
    if (!modal) return;
    const box = $('.modal-content', modal);
    box.innerHTML = '<div style="padding:80px;text-align:center" class="muted">Loading…</div>';
    modal.classList.add('open'); document.body.style.overflow = 'hidden';
    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    box.innerHTML = await res.text();
    initVariations(box);
  }
  function closeModal() { modal?.classList.remove('open'); if (!$('.drawer.open')) document.body.style.overflow = ''; }
  $$('[data-modal-close]').forEach(b => b.addEventListener('click', closeModal));

  /* ---------- Variations ---------- */
  function initVariations(scope = document) {
    $$('[data-variations]', scope).forEach(form => {
      const vars = JSON.parse(form.dataset.variations || '[]');
      const chosen = {};
      const priceBox = $('[data-price]', scope), stockBox = $('[data-stock]', scope), skuBox = $('[data-sku]', scope);
      const idInput = $('input[name=variation_id]', form);
      const groups = $$('[data-attr]', form);
      const match = () => vars.find(v => Object.entries(v.options).every(([k, val]) => chosen[k] === val) && Object.keys(v.options).length === Object.keys(chosen).length);
      function refresh() {
        groups.forEach(g => {
          const name = g.dataset.attr;
          $$('.opt', g).forEach(o => {
            const test = { ...chosen, [name]: o.dataset.value };
            const possible = vars.some(v => Object.entries(test).every(([k, val]) => v.options[k] === val) && v.in_stock);
            o.classList.toggle('disabled', !possible);
            o.classList.toggle('active', chosen[name] === o.dataset.value);
          });
          const lbl = $('label span', g); if (lbl) lbl.textContent = chosen[name] ? '— ' + chosen[name] : '';
        });
        const v = match();
        idInput.value = v && v.in_stock ? v.id : '';
        if (v) {
          if (priceBox) priceBox.innerHTML = `<span class="now">${v.price}</span>${v.regular ? `<del>${v.regular}</del><span class="save">Save ${v.discount}%</span>` : ''}`;
          priceBox?.classList.toggle('on-sale', !!v.regular);
          const instalment = $('[data-instalment]', scope);
          if (instalment) instalment.textContent = v.instalment;
          if (stockBox) { stockBox.className = 'stock' + (v.in_stock ? '' : ' out'); stockBox.textContent = v.in_stock ? 'In stock' : 'Out of stock'; }
          if (skuBox && v.sku) skuBox.textContent = v.sku;
          if (v.image) { const main = $('.main-img img, .qv-img img', scope); if (main) main.src = v.image; }
        }
      }
      groups.forEach(g => $$('.opt', g).forEach(o => o.addEventListener('click', () => {
        const name = g.dataset.attr;
        chosen[name] = chosen[name] === o.dataset.value ? undefined : o.dataset.value;
        if (!chosen[name]) delete chosen[name];
        refresh();
      })));
      // Preselect if only one option per attribute
      groups.forEach(g => { const o = $$('.opt', g); if (o.length === 1) chosen[g.dataset.attr] = o[0].dataset.value; });
      refresh();
    });
  }
  initVariations();

  /* ---------- Product gallery ---------- */
  const mainImg = $('.main-img');
  if (mainImg) {
    const img = $('img', mainImg);
    $$('.thumbs button').forEach(b => b.addEventListener('click', () => {
      $$('.thumbs button').forEach(x => x.classList.remove('active')); b.classList.add('active');
      img.style.opacity = 0;
      setTimeout(() => { img.src = b.dataset.src; img.alt = b.dataset.alt || img.alt; img.style.opacity = 1; }, 180);
    }));
    if (matchMedia('(hover: hover)').matches) {
      mainImg.addEventListener('mousemove', e => { const r = mainImg.getBoundingClientRect(); img.style.transformOrigin = `${(e.clientX - r.left) / r.width * 100}% ${(e.clientY - r.top) / r.height * 100}%`; });
      mainImg.addEventListener('mouseenter', () => mainImg.classList.add('zoom'));
      mainImg.addEventListener('mouseleave', () => mainImg.classList.remove('zoom'));
    }
  }

  /* Sticky add-to-cart bar */
  const sticky = $('.sticky-buy'), buyRow = $('.buy-row');
  if (sticky && buyRow && 'IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => sticky.classList.toggle('show', !e.isIntersecting && e.boundingClientRect.top < 0)).observe(buyRow);
  }

  /* ---------- Tabs ---------- */
  $$('.tabs').forEach(t => {
    $$('.tab-nav button', t).forEach(b => b.addEventListener('click', () => {
      $$('.tab-nav button', t).forEach(x => x.classList.toggle('active', x === b));
      $$('.tab-pane', t).forEach(p => p.classList.toggle('active', p.id === b.dataset.tab));
    }));
  });
  $$('[data-goto-tab]').forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    $(`.tab-nav button[data-tab="${a.dataset.gotoTab}"]`)?.click();
    $('.tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }));

  /* ---------- Shop filters ---------- */
  const filterForm = $('#filterForm');
  if (filterForm) {
    $$('input[type=checkbox], input[type=radio]', filterForm).forEach(i => i.addEventListener('change', () => filterForm.submit()));
  }
  $$('[data-sort]').forEach(s => s.addEventListener('change', () => {
    const u = new URL(location.href); u.searchParams.set('sort', s.value); u.searchParams.delete('page'); location.href = u;
  }));
  $('.filter-toggle')?.addEventListener('click', () => openDrawer($('.filters')));

  /* ---------- Countdown ---------- */
  $$('[data-countdown]').forEach(el => {
    const end = new Date(el.dataset.countdown).getTime();
    const tick = () => {
      let s = Math.max(0, Math.floor((end - Date.now()) / 1000));
      const parts = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60];
      $$('b', el).forEach((b, n) => b.textContent = String(parts[n]).padStart(2, '0'));
    };
    tick(); setInterval(tick, 1000);
  });

  /* Image fallback */
  document.addEventListener('error', e => {
    if (e.target.tagName === 'IMG' && !e.target.dataset.fallback) { e.target.dataset.fallback = 1; e.target.src = R.placeholder; }
  }, true);
})();
