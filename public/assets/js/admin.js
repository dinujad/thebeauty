/* The Beauty — admin: product editor + live SEO analyzer (vanilla JS) */
(function () {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const A = window.ADMIN || {};
  const form = $('[data-seo-form]') || $('form[enctype]');
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const slugify = s => String(s || '').normalize('NFKD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  const stripHtml = h => { const d = document.createElement('div'); d.innerHTML = h || ''; return (d.textContent || '').replace(/\s+/g, ' ').trim(); };
  const words = t => (t.match(/[\p{L}\p{N}'’-]+/gu) || []);
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
  const by = n => form?.querySelector(`[name="${n}"]`);
  let analyze = () => {};

  /* ---------- confirm & bulk ---------- */
  document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
  $$('[data-check-all]').forEach(c => c.addEventListener('change', () => $$('[data-row-check]').forEach(r => r.checked = c.checked)));

  /* ---------- Rich text editors (Quill) ---------- */
  const editors = {};
  if (window.Quill) {
    $$('[data-rich]').forEach(el => {
      const name = el.dataset.rich, ta = by(name) || el.parentElement.querySelector(`textarea[name="${name}"]`);
      const q = new Quill(el, {
        theme: 'snow', placeholder: el.dataset.placeholder || '',
        modules: { toolbar: { container: [[{ header: [2, 3, 4, false] }], ['bold', 'italic', 'underline', 'strike'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'image', 'blockquote'], [{ align: [] }], ['clean']], handlers: { image: () => uploadImage(q) } } }
      });
      if (ta.value) q.clipboard.dangerouslyPasteHTML(ta.value);
      const sync = () => { ta.value = q.getText().trim() || q.root.querySelector('img') ? q.root.innerHTML : ''; ta.dispatchEvent(new Event('input', { bubbles: true })); };
      q.on('text-change', debounce(sync, 150));
      editors[name] = q;
      // HTML source toggle
      const tgl = document.createElement('button');
      tgl.type = 'button'; tgl.className = 'gen-btn'; tgl.textContent = '</> HTML'; tgl.style.marginTop = '6px';
      el.after(tgl);
      let src = false;
      tgl.addEventListener('click', () => {
        src = !src;
        el.previousElementSibling.hidden = src; el.hidden = src; ta.hidden = !src;
        ta.classList.add('input'); ta.rows = 12; ta.style.fontFamily = 'Consolas,monospace'; ta.style.fontSize = '.85rem';
        if (!src) q.clipboard.dangerouslyPasteHTML(ta.value);
        tgl.textContent = src ? '✎ Visual' : '</> HTML';
      });
    });
  }
  function uploadImage(q) {
    const inp = document.createElement('input');
    inp.type = 'file'; inp.accept = 'image/*';
    inp.onchange = async () => {
      const fd = new FormData(); fd.append('image', inp.files[0]); fd.append('name', by('name')?.value || by('title')?.value || 'image');
      const res = await fetch(A.upload, { method: 'POST', headers: { 'X-CSRF-TOKEN': A.csrf, Accept: 'application/json' }, body: fd });
      const d = await res.json();
      if (d.url) { const r = q.getSelection(true); q.insertEmbed(r.index, 'image', d.url); }
      else alert('Upload failed');
    };
    inp.click();
  }

  /* ---------- Slug ---------- */
  const slugInput = $('[data-slug-input]') || by('slug');
  const slugSource = $('[data-slug-source]');
  const mirrors = $$('[data-slug-mirror]');
  let slugTouched = !!slugInput?.value;
  function setSlug(v, from) {
    if (slugInput && from !== slugInput) slugInput.value = v;
    mirrors.forEach(m => { if (m !== from) m.value = v; });
    analyze();
  }
  slugSource?.addEventListener('input', () => { if (!slugTouched) setSlug(slugify(slugSource.value)); });
  slugSource?.addEventListener('blur', () => { if (!slugTouched && slugSource.value) checkSlug(); });
  [slugInput, ...mirrors].filter(Boolean).forEach(i => {
    i.addEventListener('input', () => { slugTouched = true; setSlug(i.value, i); });
    i.addEventListener('blur', () => { setSlug(slugify(i.value), null); checkSlug(); });
  });
  async function checkSlug() {
    if (!slugInput || !slugInput.dataset.slugType) return;
    const fd = new FormData();
    fd.append('type', slugInput.dataset.slugType); fd.append('slug', slugInput.value); fd.append('name', slugSource?.value || ''); fd.append('id', slugInput.dataset.id || '');
    const res = await fetch(A.slug, { method: 'POST', headers: { 'X-CSRF-TOKEN': A.csrf, Accept: 'application/json' }, body: fd });
    const d = await res.json();
    if (d.slug && d.slug !== slugInput.value) setSlug(d.slug);
  }

  /* ---------- Product data tabs & type ---------- */
  $$('[data-pdata]').forEach(b => b.addEventListener('click', () => {
    $$('[data-pdata]').forEach(x => x.classList.toggle('active', x === b));
    $$('.pdata-pane').forEach(p => p.classList.toggle('active', p.id === 'pdata-' + b.dataset.pdata));
  }));
  const typeSel = $('[data-product-type]');
  function applyType() {
    if (!typeSel) return;
    const variable = typeSel.value === 'variable';
    $$('[data-variable-only]').forEach(e => e.hidden = !variable);
    $$('[data-simple-only]').forEach(e => e.hidden = variable);
    if (!variable && $('[data-pdata="variations"].active')) $('[data-pdata="general"]').click();
    analyze();
  }
  typeSel?.addEventListener('change', applyType);
  applyType();

  $('[data-toggle-schedule]')?.addEventListener('click', e => { e.preventDefault(); const s = $('[data-schedule]'); s.hidden = !s.hidden; });
  const discountHint = () => {
    const r = parseFloat(by('regular_price')?.value), s = parseFloat(by('sale_price')?.value), h = $('[data-discount-hint]');
    if (!h) return;
    h.textContent = r && s && s < r ? `${Math.round((r - s) / r * 100)}% off — customers save ${(r - s).toFixed(2)}` : (s >= r ? 'Sale price must be lower than the regular price' : '');
    h.style.color = s >= r ? 'var(--bad)' : 'var(--good)';
  };
  ['regular_price', 'sale_price'].forEach(n => by(n)?.addEventListener('input', discountHint));
  discountHint();
  const ms = $('[data-manage-stock]');
  const msApply = () => $$('[data-stock-fields]').forEach(f => f.hidden = !ms.checked);
  ms?.addEventListener('change', msApply); ms && msApply();

  /* ---------- Repeaters ---------- */
  let uid = Date.now();
  function addFromTpl(tplId, list) { const t = $(tplId); if (!t) return; list.insertAdjacentHTML('beforeend', t.innerHTML.replaceAll('__i__', 'n' + (uid++))); }
  $('[data-add-attr]')?.addEventListener('click', () => addFromTpl('#tplAttr', $('[data-attr-list]')));
  $('[data-add-faq]')?.addEventListener('click', () => addFromTpl('#tplFaq', $('[data-faq-list]')));
  document.addEventListener('click', e => {
    const rm = e.target.closest('[data-rm-row]');
    if (rm) { e.preventDefault(); rm.closest('[data-attr-row],[data-faq-row],[data-var-row]')?.remove(); analyze(); }
    const chip = e.target.closest('[data-rm-chip]');
    if (chip) chip.parentElement.remove();
  });

  /* ---------- Variations ---------- */
  function varAttrs() {
    return $$('[data-attr-row]').filter(r => $('[data-attr-variation]', r)?.checked).map(r => ({
      name: $('[data-attr-name]', r).value.trim(),
      values: $('[data-attr-values]', r).value.split('|').map(v => v.trim()).filter(Boolean),
    })).filter(a => a.name && a.values.length);
  }
  function varRow(attrs, preset = {}) {
    const i = 'n' + (uid++);
    const selects = attrs.map(a => `<select name="variations[${i}][options][${esc(a.name)}]" onclick="event.stopPropagation()"><option value="">Any ${esc(a.name)}…</option>${a.values.map(v => `<option ${preset[a.name] === v ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select>`).join('');
    const regular = by('regular_price')?.value || '';
    return `<details class="repeater-row var-row" data-var-row open><summary><span>#</span>${selects}<span style="margin-left:auto"></span><button type="button" class="link-danger" data-rm-row>Remove</button></summary>
      <div class="row-4"><div class="field"><label>SKU</label><input name="variations[${i}][sku]"></div>
      <div class="field"><label>Regular price</label><input type="number" step="0.01" min="0" name="variations[${i}][regular_price]" value="${esc(regular)}" required></div>
      <div class="field"><label>Sale price</label><input type="number" step="0.01" min="0" name="variations[${i}][sale_price]"></div>
      <div class="field"><label>Stock qty</label><input type="number" name="variations[${i}][stock_quantity]" placeholder="Unlimited"></div></div>
      <div class="row-4"><div class="field"><label>Stock status</label><select name="variations[${i}][stock_status]"><option value="instock">In stock</option><option value="outofstock">Out of stock</option><option value="onbackorder">Backorder</option></select></div>
      <div class="field"><label>Swatch colour</label><input type="color" name="variations[${i}][swatch_color]" value="#e0457b" style="height:39px;padding:3px"></div>
      <div class="field"><label>Image</label><input type="file" name="variations[${i}][image_file]" accept="image/*" style="font-size:.8rem"></div>
      <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="variations[${i}][is_active]" value="1" checked> Enabled</label></div></div></details>`;
  }
  $('[data-add-variation]')?.addEventListener('click', () => {
    const attrs = varAttrs();
    if (!attrs.length) return alert('First add an attribute (e.g. Shade) in the Attributes tab and tick “Used for variations”.');
    $('[data-var-list]').insertAdjacentHTML('beforeend', varRow(attrs));
  });
  $('[data-gen-variations]')?.addEventListener('click', () => {
    const attrs = varAttrs();
    if (!attrs.length) return alert('First add an attribute (e.g. Shade) in the Attributes tab and tick “Used for variations”.');
    const combos = attrs.reduce((acc, a) => acc.flatMap(c => a.values.map(v => ({ ...c, [a.name]: v }))), [{}]);
    if (combos.length > 50 && !confirm(`This will create ${combos.length} variations. Continue?`)) return;
    const list = $('[data-var-list]');
    const existing = $$('[data-var-row]', list).map(r => JSON.stringify($$('select[name*="[options]"]', r).map(s => s.value)));
    combos.forEach(c => {
      const key = JSON.stringify(attrs.map(a => c[a.name]));
      if (!existing.includes(key)) list.insertAdjacentHTML('beforeend', varRow(attrs, c));
    });
  });

  /* ---------- Linked product pickers ---------- */
  $$('[data-picker]').forEach(p => {
    const input = $('[data-picker-input]', p), results = $('[data-picker-results]', p), chips = $('[data-picker-chips]', p), field = p.dataset.picker;
    input.addEventListener('input', debounce(async () => {
      if (input.value.length < 2) { results.classList.remove('open'); return; }
      const res = await fetch(A.productSearch + '?q=' + encodeURIComponent(input.value), { headers: { Accept: 'application/json' } });
      const list = await res.json();
      results.innerHTML = list.map(x => `<button type="button" data-id="${x.id}" data-name="${esc(x.name)}">${esc(x.name)} <small class="link-muted">${esc(x.sku || '')}</small></button>`).join('') || '<div style="padding:8px 12px" class="link-muted">No products found</div>';
      results.classList.add('open');
    }));
    results.addEventListener('click', e => {
      const b = e.target.closest('button'); if (!b) return;
      if (!$(`input[value="${b.dataset.id}"]`, chips)) chips.insertAdjacentHTML('beforeend', `<span>${esc(b.dataset.name)}<input type="hidden" name="${field}[]" value="${b.dataset.id}"><button type="button" data-rm-chip>×</button></span>`);
      results.classList.remove('open'); input.value = '';
    });
    document.addEventListener('click', e => { if (!p.contains(e.target)) results.classList.remove('open'); });
  });

  /* ---------- Tags ---------- */
  const tagBox = $('[data-tag-input]'), tagVal = $('[data-tags-value]');
  if (tagBox && tagVal) {
    const input = $('input', tagBox);
    let tags = tagVal.value.split(',').map(t => t.trim()).filter(Boolean);
    const render = () => {
      $$('span', tagBox).forEach(s => s.remove());
      tags.forEach((t, i) => input.insertAdjacentHTML('beforebegin', `<span>${esc(t)}<button type="button" data-i="${i}">×</button></span>`));
      tagVal.value = tags.join(', ');
    };
    const add = () => { input.value.split(',').map(t => t.trim()).filter(Boolean).forEach(t => { if (!tags.map(x => x.toLowerCase()).includes(t.toLowerCase())) tags.push(t); }); input.value = ''; render(); };
    input.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(); } if (e.key === 'Backspace' && !input.value) { tags.pop(); render(); } });
    input.addEventListener('blur', add);
    tagBox.addEventListener('click', e => { const b = e.target.closest('button[data-i]'); if (b) { tags.splice(+b.dataset.i, 1); render(); } else input.focus(); });
    render();
  }

  /* ---------- Images ---------- */
  const featFile = $('[data-featured-file]'), featPrev = $('[data-featured-preview]');
  featFile?.addEventListener('change', () => {
    const f = featFile.files[0]; if (!f) return;
    $('img', featPrev).src = URL.createObjectURL(f); featPrev.hidden = false;
    $('[data-remove-featured-input]').value = 0;
    analyze();
  });
  $('[data-remove-featured]')?.addEventListener('click', () => { featPrev.hidden = true; featFile.value = ''; $('[data-remove-featured-input]').value = 1; analyze(); });
  $('[data-gallery-files]')?.addEventListener('change', e => {
    const g = $('[data-gallery]');
    $$('.gi.new', g).forEach(x => x.remove());
    Array.from(e.target.files).forEach(f => g.insertAdjacentHTML('beforeend', `<div class="gi new"><img src="${URL.createObjectURL(f)}" alt=""></div>`));
    analyze();
  });
  document.addEventListener('click', e => { const b = e.target.closest('[data-rm-gallery]'); if (b) { b.closest('.gi').remove(); analyze(); } });
  $$('.img-drop').forEach(d => {
    ['dragenter', 'dragover'].forEach(ev => d.addEventListener(ev, () => d.classList.add('drag')));
    ['dragleave', 'drop'].forEach(ev => d.addEventListener(ev, () => d.classList.remove('drag')));
  });
  // generic image preview for simple forms
  $$('input[type=file][data-preview]').forEach(i => i.addEventListener('change', () => { const t = $(i.dataset.preview); if (t && i.files[0]) { t.src = URL.createObjectURL(i.files[0]); t.hidden = false; } }));

  /* ---------- Category filter ---------- */
  $('[data-filter-cats]')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    $$('[data-cat-box] .check').forEach(l => l.hidden = q && !l.textContent.toLowerCase().includes(q));
  });

  /* ================================================================
     SEO ANALYZER
     ================================================================ */
  const box = $('[data-seo-box]');
  if (box && form) {
    const type = box.dataset.type, full = box.dataset.full === '1', urlBase = box.dataset.urlBase;
    const f = n => $(`[data-seo="${n}"]`, form);
    const nameEl = by('name') || by('title');
    const contentEl = by('description') || by('content');
    const shortEl = by('short_description') || by('excerpt');
    const canvas = document.createElement('canvas').getContext('2d');
    const px = (t, font) => { canvas.font = font; return canvas.measureText(t).width; };
    const truncPx = (t, max, font) => { if (px(t, font) <= max) return t; let s = t; while (s.length && px(s + ' …', font) > max) s = s.slice(0, -1); return s.trimEnd() + ' …'; };
    const TRANSITIONS = ['also', 'because', 'but', 'however', 'therefore', 'moreover', 'furthermore', 'additionally', 'finally', 'first', 'second', 'then', 'next', 'for example', 'for instance', 'in addition', 'as a result', 'meanwhile', 'plus', 'so', 'while', 'whereas', 'thus', 'instead', 'similarly', 'in fact', 'especially', 'after', 'before', 'overall', 'in short'];
    let serpMode = 'desktop';

    const brandName = () => { const s = f('brand'); return s && s.value ? s.options[s.selectedIndex].text.trim() : ''; };
    const firstCat = () => $('[data-cat-box] input:checked')?.dataset.catName || '';
    const priceText = () => { const p = parseFloat(by('sale_price')?.value) || parseFloat(by('regular_price')?.value); return p ? (A.currency === 'LKR' ? 'Rs ' : '') + p.toLocaleString('en-US', { minimumFractionDigits: 2 }) : ''; };
    const renderVars = t => t.replaceAll('%title%', nameEl?.value || '').replaceAll('%sep%', A.sep).replaceAll('%sitename%', A.siteName)
      .replaceAll('%brand%', brandName()).replaceAll('%category%', firstCat()).replaceAll('%price%', priceText()).replace(/\s+/g, ' ').trim();
    const seoTitle = () => renderVars(f('title').value || A.titleFormat);
    const autoDesc = () => (stripHtml(shortEl?.value) || stripHtml(contentEl?.value)).slice(0, 158);
    const seoDesc = () => f('description').value.trim() || autoDesc();
    const slug = () => slugInput?.value || mirrors[0]?.value || '';
    const has = (hay, kw) => { if (!kw) return false; hay = hay.toLowerCase(); return hay.includes(kw) || kw.split(/\s+/).every(w => hay.includes(w)); };
    const countKw = (text, kw) => { if (!kw) return 0; const re = new RegExp('(^|[^\\p{L}\\p{N}])' + kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+') + '(?=$|[^\\p{L}\\p{N}])', 'giu'); return (text.match(re) || []).length; };
    const syllables = w => { w = w.toLowerCase().replace(/[^a-z]/g, ''); if (w.length <= 3) return 1; w = w.replace(/(?:[^laeiouy]es|ed|[^laeiouy]e)$/, '').replace(/^y/, ''); return Math.max(1, (w.match(/[aeiouy]{1,2}/g) || []).length); };

    analyze = debounce(() => {
      const kw = (f('keyword')?.value || '').trim().toLowerCase();
      const name = nameEl?.value || '';
      const title = seoTitle(), desc = seoDesc(), s = slug();
      const html = contentEl?.value || '', text = stripHtml(html), wc = words(text).length;
      const doc = document.createElement('div'); doc.innerHTML = html;
      const shortText = stripHtml(shortEl?.value || '');
      const checks = [];
      const add = (group, status, msg, w = 1) => checks.push({ group, status, msg, w });

      // Counters & meters
      const tLen = title.length, tPx = px(title, '20px arial'), dLen = desc.length;
      $('[data-count="title"]').textContent = `${tLen} characters · ${Math.round(tPx)}px`;
      $('[data-count="description"]').textContent = `${dLen} characters` + (!f('description').value.trim() && dLen ? ' (auto)' : '');
      const meter = (el, ratio, good) => { el.style.width = Math.min(100, ratio * 100) + '%'; el.style.background = good === 'good' ? 'var(--good)' : good === 'ok' ? 'var(--ok)' : 'var(--bad)'; };
      meter($('[data-meter="title"]'), tPx / 580, tPx > 580 ? 'bad' : tLen >= 40 ? 'good' : 'ok');
      meter($('[data-meter="description"]'), dLen / 160, dLen > 160 ? 'ok' : dLen >= 120 ? 'good' : dLen >= 70 ? 'ok' : 'bad');
      const wcEl = $('[data-wordcount="description"]'); if (wcEl) wcEl.textContent = wc + ' words';

      // SERP preview
      const maxT = serpMode === 'mobile' ? 500 : 580, maxD = serpMode === 'mobile' ? 650 : 920;
      $('[data-serp-title]').textContent = truncPx(title || name || 'Your SEO title', maxT, (serpMode === 'mobile' ? '18px' : '20px') + ' arial');
      const url = urlBase + (s || 'your-url');
      $('[data-serp-url]').textContent = url.replace(/^https?:\/\//, '').replace(/\//g, ' › ').replace(/ › $/, '');
      let dShow = esc(truncPx(desc || 'Add a meta description to control how this page appears in Google.', maxD, '14px arial'));
      if (kw) kw.split(/\s+/).filter(w => w.length > 2).forEach(w => { dShow = dShow.replace(new RegExp(`(${w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi'), '<b>$1</b>'); });
      $('[data-serp-desc]').innerHTML = dShow;
      const rich = $('[data-serp-rich]');
      if (rich) {
        const price = priceText(), stock = by('stock_status')?.value;
        rich.innerHTML = [price && `<span>${esc(price)}</span>`, stock && `<span>${stock === 'outofstock' ? 'Out of stock' : 'In stock'}</span>`, brandName() && `<span>${esc(brandName())}</span>`].filter(Boolean).join(' · ');
      }

      // Social preview
      const ogT = f('og_title')?.value || title, ogD = f('og_description')?.value || desc;
      $$('[data-og-title]').forEach(e => e.textContent = ogT);
      $$('[data-og-desc]').forEach(e => e.textContent = ogD);
      const ogFile = $('[data-og-file]')?.files?.[0];
      const featImg = $('[data-featured-preview]:not([hidden]) img')?.src;
      const ogImg = ogFile ? URL.createObjectURL(ogFile) : ($('[data-og-preview]')?.dataset.ogCurrent || featImg || '');
      $$('[data-og-preview]').forEach(e => e.style.backgroundImage = ogImg ? `url('${ogImg}')` : '');

      /* --- SEO checks --- */
      if (!kw) add('seo', 'bad', 'No focus keyphrase set. Enter the main term customers search for.', 3);
      else {
        const kwWords = kw.split(/\s+/).length;
        add('seo', kwWords <= 4 ? 'good' : 'ok', `Keyphrase length: ${kwWords} word(s)${kwWords > 4 ? ' — consider a shorter phrase.' : ' — good.'}`, 1);
        const tl = title.toLowerCase();
        add('seo', tl.startsWith(kw) ? 'good' : has(tl, kw) ? 'ok' : 'bad', tl.startsWith(kw) ? 'Keyphrase at the beginning of the SEO title. 👍' : has(tl, kw) ? 'Keyphrase in SEO title — move it closer to the beginning for more impact.' : 'Keyphrase does not appear in the SEO title.', 3);
        add('seo', has(desc, kw) ? 'good' : 'bad', has(desc, kw) ? 'Keyphrase appears in the meta description.' : 'Add the keyphrase to the meta description.', 2);
        const kwSlug = slugify(kw);
        add('seo', s.includes(kwSlug) ? 'good' : kwSlug.split('-').every(w => s.includes(w)) ? 'ok' : 'bad', s.includes(kwSlug) ? 'Keyphrase in URL slug.' : 'Include the keyphrase in the URL slug.', 2);
        const firstPara = stripHtml((doc.querySelector('p') || doc).innerHTML || '').split(/\s+/).slice(0, 120).join(' ');
        add('seo', has(firstPara, kw) ? 'good' : 'bad', has(firstPara, kw) ? 'Keyphrase appears in the introduction.' : 'Use the keyphrase in the first paragraph of the description.', 2);
        const cnt = countKw(text, kw), density = wc ? cnt * kw.split(/\s+/).length / wc * 100 : 0;
        add('seo', density >= 0.5 && density <= 3 ? 'good' : cnt > 0 ? 'ok' : 'bad', `Keyphrase density ${density.toFixed(1)}% (found ${cnt}×). ${density > 3 ? 'Over-optimised — use it less.' : density < 0.5 ? 'Aim for 0.5–3%.' : 'Great!'}`, 2);
        const heads = $$('h2,h3,h4', doc).map(h => h.textContent).join(' ');
        add('seo', has(heads, kw) ? 'good' : heads ? 'ok' : 'bad', has(heads, kw) ? 'Keyphrase used in a subheading.' : heads ? 'Use the keyphrase (or a synonym) in at least one H2/H3 subheading.' : 'Add H2/H3 subheadings and include the keyphrase in one.', 1);
        const alts = [f('alt')?.value || '', ...$$('[data-seo="gallery-alt"]').map(i => i.value), ...$$('img', doc).map(i => i.alt || '')].join(' ');
        add('seo', has(alts, kw) ? 'good' : 'bad', has(alts, kw) ? 'Keyphrase found in image alt text.' : 'Add the keyphrase to an image alt attribute.', 1);
        if (shortEl) add('seo', has(shortText, kw) ? 'good' : 'ok', has(shortText, kw) ? 'Keyphrase in the short description.' : 'Mention the keyphrase in the short description.', 1);
        const sec = (f('secondary')?.value || '').split(',').map(x => x.trim().toLowerCase()).filter(Boolean);
        if (sec.length) { const used = sec.filter(x => has(text + ' ' + shortText, x)).length; add('seo', used === sec.length ? 'good' : used ? 'ok' : 'bad', `Related keyphrases used in content: ${used}/${sec.length}.`, 1); }
      }
      const minWords = type === 'product' ? 300 : type === 'post' ? 600 : 250;
      add('seo', wc >= minWords ? 'good' : wc >= minWords / 2 ? 'ok' : 'bad', `Text length: ${wc} words. ${wc >= minWords ? 'Good amount of content.' : `Aim for at least ${minWords} words — thin pages rank poorly.`}`, 3);
      add('seo', tPx > 580 ? 'bad' : tLen < 30 ? 'ok' : 'good', tPx > 580 ? 'SEO title is too wide and will be cut off in Google.' : tLen < 30 ? 'SEO title is short — use the space to add benefits or brand.' : 'SEO title width is good.', 2);
      add('seo', dLen >= 120 && dLen <= 160 ? 'good' : dLen > 160 ? 'ok' : dLen ? 'ok' : 'bad', !dLen ? 'No meta description.' : dLen > 160 ? `Meta description is ${dLen} chars — may be truncated.` : dLen < 120 ? `Meta description is ${dLen} chars — make it longer (120–160).` : 'Meta description length is perfect.', 2);
      const links = $$('a[href]', doc).map(a => a.getAttribute('href'));
      const internal = links.filter(h => h.startsWith('/') || h.startsWith(A.site)).length, external = links.length - internal;
      add('seo', internal ? 'good' : 'ok', internal ? `${internal} internal link(s) — good for SEO.` : 'No internal links. Link to related categories or products.', 1);
      add('seo', external ? 'good' : 'ok', external ? `${external} outbound link(s).` : 'No outbound links (optional: cite ingredient studies or brand pages).', 1);
      add('seo', $$('h1', doc).length ? 'bad' : 'good', $$('h1', doc).length ? 'Content contains an H1 — the page already has one; use H2/H3 instead.' : 'Single H1 (product name) — good.', 1);
      if (f('noindex')?.checked) add('seo', 'bad', 'This page is set to noindex — it will NOT appear in Google.', 3);

      /* --- Readability --- */
      const sentences = text.split(/(?<=[.!?])\s+/).filter(x => words(x).length > 0);
      if (sentences.length) {
        const long = sentences.filter(x => words(x).length > 20).length / sentences.length * 100;
        add('read', long <= 25 ? 'good' : long <= 40 ? 'ok' : 'bad', `${Math.round(long)}% of sentences are longer than 20 words${long > 25 ? ' — shorten some sentences.' : '.'}`, 2);
        const trans = sentences.filter(x => TRANSITIONS.some(t => new RegExp(`\\b${t}\\b`, 'i').test(x))).length / sentences.length * 100;
        add('read', trans >= 30 ? 'good' : trans >= 15 ? 'ok' : 'bad', `Transition words in ${Math.round(trans)}% of sentences${trans < 30 ? ' — use more (however, also, because…).' : '.'}`, 1);
        const syl = words(text).reduce((a, w) => a + syllables(w), 0);
        const flesch = 206.835 - 1.015 * (wc / sentences.length) - 84.6 * (syl / Math.max(1, wc));
        add('read', flesch >= 60 ? 'good' : flesch >= 45 ? 'ok' : 'bad', `Flesch reading ease: ${Math.round(flesch)} — ${flesch >= 60 ? 'easy to read.' : 'fairly difficult; simplify wording.'}`, 1);
      } else add('read', 'bad', 'Add a description to analyse readability.', 2);
      const paras = $$('p', doc).map(p => words(p.textContent).length);
      if (paras.length) add('read', paras.every(n => n <= 150) ? 'good' : 'ok', paras.every(n => n <= 150) ? 'Paragraph length is good.' : 'Some paragraphs exceed 150 words — split them up.', 1);
      if (wc > 300) add('read', $$('h2,h3', doc).length ? 'good' : 'bad', $$('h2,h3', doc).length ? 'Text is broken up with subheadings.' : 'Long text without subheadings — add H2/H3s.', 1);
      if ($$('ul,ol', doc).length) add('read', 'good', 'Uses bullet lists — easy to scan.', 1); else add('read', 'ok', 'Add a bullet list of key benefits for scannability.', 1);

      /* --- Product checks --- */
      if (type === 'product') {
        const variable = typeSel?.value === 'variable';
        const priceOk = variable ? $$('[data-var-row]').length > 0 : parseFloat(by('regular_price')?.value) > 0;
        add('product', priceOk ? 'good' : 'bad', priceOk ? 'Price is set (shown in Google rich results).' : variable ? 'Add at least one variation with a price.' : 'Set a regular price.', 3);
        add('product', f('sku')?.value ? 'good' : 'ok', f('sku')?.value ? 'SKU is set.' : 'Add a SKU for inventory and Google Merchant.', 1);
        add('product', brandName() ? 'good' : 'bad', brandName() ? 'Brand is set (used in Product schema).' : 'Select a brand — Google uses it in product listings.', 2);
        add('product', f('gtin')?.value || f('mpn')?.value ? 'good' : 'ok', f('gtin')?.value || f('mpn')?.value ? 'Product identifier (GTIN/MPN) present.' : 'Add the barcode (GTIN) or MPN in the Schema tab for Google Shopping.', 2);
        const hasImg = !!$('[data-featured-preview]:not([hidden])');
        add('product', hasImg ? 'good' : 'bad', hasImg ? 'Product image set.' : 'Upload a product image.', 3);
        const gal = $$('[data-gallery] .gi').length;
        add('product', gal >= 2 ? 'good' : gal ? 'ok' : 'bad', `${gal} gallery image(s). ${gal < 2 ? 'Add more angles, textures and swatches.' : ''}`, 1);
        add('product', f('alt')?.value ? 'good' : 'bad', f('alt')?.value ? 'Featured image has alt text.' : 'Add alt text to the product image.', 1);
        add('product', words(shortText).length >= 15 ? 'good' : shortText ? 'ok' : 'bad', words(shortText).length >= 15 ? 'Short description is helpful.' : 'Write a 15–50 word short description.', 1);
        add('product', $('[data-cat-box] input:checked') ? 'good' : 'bad', $('[data-cat-box] input:checked') ? 'Assigned to a category.' : 'Assign at least one category.', 2);
        add('product', $$('[data-faq-row]').length ? 'good' : 'ok', $$('[data-faq-row]').length ? 'FAQs added (FAQ rich snippet).' : 'Add FAQs to win extra space in search results.', 1);
      }

      /* --- Score --- */
      const tot = checks.reduce((a, c) => a + c.w, 0), got = checks.reduce((a, c) => a + (c.status === 'good' ? c.w : c.status === 'ok' ? c.w / 2 : 0), 0);
      let score = tot ? Math.round(got / tot * 100) : 0;
      if (!kw) score = Math.min(score, 45);
      const color = score >= 80 ? 'var(--good)' : score >= 50 ? 'var(--ok)' : 'var(--bad)';
      $$('[data-score-ring]').forEach(r => { r.style.setProperty('--v', score); r.style.setProperty('--c', color); });
      $$('[data-score-text]').forEach(t => t.textContent = score);
      $('[data-score-input]').value = score;
      $('[data-score-label]').textContent = !kw ? 'Add a focus keyphrase for a full analysis' : score >= 80 ? 'Great! This page is well optimised 🎉' : score >= 50 ? 'OK — fix the orange & red items to improve' : 'Needs improvement — see the Analysis tab';
      const order = { bad: 0, ok: 1, good: 2 };
      ['seo', 'read', 'product'].forEach(g => {
        const ul = $(`[data-checks="${g}"]`); if (!ul) return;
        const list = checks.filter(c => c.group === g).sort((a, b) => order[a.status] - order[b.status]);
        ul.innerHTML = list.map(c => `<li class="${c.status}">${c.msg}</li>`).join('');
        const gs = $(`[data-group-score="${g}"]`);
        if (gs) { const bad = list.filter(c => c.status !== 'good').length; gs.innerHTML = bad ? `<span class="pill orange">${bad} to improve</span>` : '<span class="pill green">All good</span>'; }
      });
      const issues = checks.filter(c => c.status === 'bad').length;
      $('[data-issue-count]').textContent = issues;
      $('[data-issue-count]').className = 'pill ' + (issues ? 'red' : 'green');
      const dot = (n, st) => { const d = $(`[data-dot="${n}"]`); if (d) d.style.background = st === 'good' ? 'var(--good)' : st === 'ok' ? 'var(--ok)' : 'var(--bad)'; };
      dot('general', tPx <= 580 && dLen >= 120 && dLen <= 160 && kw ? 'good' : kw ? 'ok' : 'bad');
      dot('analysis', score >= 80 ? 'good' : score >= 50 ? 'ok' : 'bad');

      /* --- Schema preview --- */
      const sp = $('[data-schema-preview]');
      if (sp) {
        const reg = parseFloat(by('regular_price')?.value) || 0, sale = parseFloat(by('sale_price')?.value) || 0;
        const schema = {
          '@context': 'https://schema.org', '@type': by('schema_type')?.value || 'Product', name: name, url: urlBase + s,
          image: [featImg].filter(Boolean), description: desc, sku: f('sku')?.value || undefined, gtin: f('gtin')?.value || undefined, mpn: f('mpn')?.value || undefined,
          brand: brandName() ? { '@type': 'Brand', name: brandName() } : undefined, category: firstCat() || undefined,
          offers: { '@type': 'Offer', priceCurrency: A.currency, price: (sale && sale < reg ? sale : reg).toFixed(2), availability: 'https://schema.org/' + (by('stock_status')?.value === 'outofstock' ? 'OutOfStock' : 'InStock'), itemCondition: 'https://schema.org/NewCondition' },
        };
        const faqs = $$('[data-faq-row]').map(r => ({ q: $('input', r).value, a: $('textarea', r).value })).filter(x => x.q && x.a);
        let out = JSON.stringify(schema, null, 2);
        if (faqs.length) out += '\n\n' + JSON.stringify({ '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: faqs.map(x => ({ '@type': 'Question', name: x.q, acceptedAnswer: { '@type': 'Answer', text: x.a } })) }, null, 2);
        sp.textContent = out;
      }
    }, 200);

    /* --- generators --- */
    const titleCase = s => s.replace(/\b\w/g, c => c.toUpperCase());
    const gen = {
      keyword() {
        if (f('keyword').value) return;
        let n = (nameEl?.value || '').toLowerCase();
        const b = brandName().toLowerCase(); if (b) n = n.replace(b, '');
        n = n.replace(/\b\d+\s?(ml|g|gm|oz|l)\b/g, '').replace(/[^a-z0-9\s%+-]/g, ' ').replace(/\s+/g, ' ').trim();
        f('keyword').value = n.split(' ').slice(0, 4).join(' ');
      },
      title() {
        const kw = f('keyword').value.trim(), name = nameEl?.value.trim() || '';
        let base = name;
        if (kw && !name.toLowerCase().includes(kw.toLowerCase())) base = `${titleCase(kw)} – ${name}`;
        const opts = type === 'product'
          ? [`${base} | Price in Sri Lanka`, `${base} | ${A.siteName}`, `${base} %sep% %sitename%`, base]
          : [`${base} %sep% %sitename%`, base];
        f('title').value = opts.find(o => renderVars(o).length <= 60) || base.slice(0, 60);
      },
      description() {
        const kw = f('keyword').value.trim();
        let src = stripHtml(shortEl?.value) || stripHtml(contentEl?.value) || nameEl?.value || '';
        let first = src.split(/(?<=[.!?])\s+/).slice(0, 2).join(' ');
        if (kw && !first.toLowerCase().includes(kw.toLowerCase())) first = (type === 'product' ? `Shop ${kw} online. ` : `${titleCase(kw)}: `) + first;
        const cta = type === 'product' ? ' ✓ 100% authentic ✓ Island-wide delivery ✓ COD.' : '';
        let d = first;
        if (d.length + cta.length <= 160) d += cta;
        if (d.length > 158) d = d.slice(0, 155).replace(/\s+\S*$/, '') + '…';
        f('description').value = d;
      },
      alt() {
        const el = f('alt'); if (!el) return;
        const kw = f('keyword')?.value.trim(), name = nameEl?.value || '', b = brandName();
        let a = (b && !name.toLowerCase().includes(b.toLowerCase()) ? b + ' ' : '') + name;
        if (kw && !a.toLowerCase().includes(kw.toLowerCase())) a += ` – ${kw}`;
        el.value = a;
        $$('[data-seo="gallery-alt"]').forEach((g, i) => { if (!g.value) g.value = `${a} ${i + 2}`; });
      },
    };
    $$('[data-gen]').forEach(b => b.addEventListener('click', () => { gen[b.dataset.gen]?.(); analyze(); }));
    $('[data-gen-all]')?.addEventListener('click', () => {
      gen.keyword(); gen.title(); gen.description(); if (!f('alt')?.value) gen.alt();
      analyze(); toast('SEO fields generated — review and adjust them ✨');
    });
    $$('[data-insert]').forEach(b => b.addEventListener('click', () => {
      const t = $('#' + b.dataset.target); const pos = t.selectionStart ?? t.value.length;
      t.value = t.value.slice(0, pos) + (pos && t.value[pos - 1] !== ' ' ? ' ' : '') + b.dataset.insert + ' ' + t.value.slice(pos);
      t.focus(); analyze();
    }));

    $$('[data-seo-tab]').forEach(b => b.addEventListener('click', () => {
      $$('[data-seo-tab]').forEach(x => x.classList.toggle('active', x === b));
      $$('.seo-pane', box).forEach(p => p.classList.toggle('active', p.id === b.dataset.seoTab));
    }));
    $$('[data-serp-mode]').forEach(b => b.addEventListener('click', () => {
      serpMode = b.dataset.serpMode;
      $$('[data-serp-mode]').forEach(x => x.classList.toggle('active', x === b));
      $('[data-serp]').classList.toggle('mobile', serpMode === 'mobile');
      analyze();
    }));
    form.addEventListener('input', analyze);
    form.addEventListener('change', analyze);
    analyze();
  }

  function toast(msg) {
    let w = $('.toast-wrap'); if (!w) { w = document.createElement('div'); w.className = 'toast-wrap'; document.body.appendChild(w); }
    const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; w.appendChild(t);
    setTimeout(() => t.remove(), 3500);
  }

  /* Warn about unsaved changes */
  if (form && box) {
    let dirty = false;
    form.addEventListener('input', () => dirty = true);
    form.addEventListener('submit', () => dirty = false);
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }
})();
