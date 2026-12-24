@php
  /** @var \Illuminate\Database\Eloquent\Model $model */
  $full = $full ?? false;
  $ogImage = $model->og_image ? media($model->og_image) : null;
@endphp
<div class="card seo-card" id="seoBox" data-seo-box data-type="{{ $type }}" data-url-base="{{ $urlBase }}" data-full="{{ $full ? 1 : 0 }}">
  <div class="card-h">
    <div style="display:flex;align-items:center;gap:14px">
      <div class="score-ring" data-score-ring><span data-score-text>0</span></div>
      <div>
        <h3>SEO Optimizer</h3>
        <small class="link-muted" data-score-label>Add a focus keyword to start the analysis</small>
      </div>
    </div>
    <input type="hidden" name="seo_score" value="{{ (int) $model->seo_score }}" data-score-input>
    <button type="button" class="gen-btn" data-gen-all>✨ Auto-generate SEO</button>
  </div>

  <div class="seo-tabs">
    <button type="button" class="active" data-seo-tab="seo-general"><span class="dot" data-dot="general"></span> General</button>
    <button type="button" data-seo-tab="seo-analysis"><span class="dot" data-dot="analysis"></span> Analysis <span class="pill" data-issue-count>0</span></button>
    <button type="button" data-seo-tab="seo-social">Social</button>
    @if($full)<button type="button" data-seo-tab="seo-schema">Schema</button>@endif
    @if($full)<button type="button" data-seo-tab="seo-faq">FAQs</button>@endif
    <button type="button" data-seo-tab="seo-advanced">Advanced</button>
  </div>

  {{-- GENERAL --}}
  <div class="seo-pane active" id="seo-general">
    <div class="field">
      <div class="label-row"><label for="focus_keyword">Focus keyphrase</label><span class="hint" style="margin:0">The main search term you want this page to rank for</span></div>
      <input id="focus_keyword" name="focus_keyword" value="{{ old('focus_keyword', $model->focus_keyword) }}" placeholder="e.g. niacinamide serum" data-seo="keyword" autocomplete="off">
    </div>
    @if($full)
    <div class="field">
      <div class="label-row"><label for="secondary_keywords">Related keyphrases</label><span class="hint" style="margin:0">Comma separated synonyms / long-tail terms</span></div>
      <input id="secondary_keywords" name="secondary_keywords" value="{{ old('secondary_keywords', $model->secondary_keywords) }}" placeholder="e.g. niacinamide price in sri lanka, pore serum" data-seo="secondary">
    </div>
    @endif

    <div class="label-row" style="margin-top:18px"><label>Google preview</label>
      <div class="serp-toggle"><button type="button" class="active" data-serp-mode="desktop">Desktop</button><button type="button" data-serp-mode="mobile">Mobile</button></div>
    </div>
    <div class="serp" data-serp>
      <div class="serp-site"><span class="fav"><img src="{{ setting('favicon') ? media(setting('favicon')) : asset('favicon.svg') }}" alt=""></span><div><b>{{ setting('site_name', config('app.name')) }}</b><small data-serp-url></small></div></div>
      <div class="serp-title" data-serp-title></div>
      <div class="serp-desc" data-serp-desc></div>
      @if($type === 'product')<div class="serp-rich" data-serp-rich></div>@endif
    </div>

    <div class="field" style="margin-top:18px">
      <div class="label-row"><label for="meta_title">SEO title</label><button type="button" class="gen-btn" data-gen="title">✨ Generate</button></div>
      <input id="meta_title" name="meta_title" value="{{ old('meta_title', $model->meta_title) }}" placeholder="Leave empty to use the default title template" data-seo="title" maxlength="255">
      <div class="var-tags">
        @foreach(['%title%' => 'Title', '%sep%' => 'Separator', '%sitename%' => 'Site name'] + ($type === 'product' ? ['%brand%' => 'Brand', '%category%' => 'Category', '%price%' => 'Price'] : []) as $var => $lbl)
          <button type="button" data-insert="{{ $var }}" data-target="meta_title">+ {{ $lbl }}</button>
        @endforeach
      </div>
      <div class="meter"><i data-meter="title"></i></div>
      <div class="meter-row"><span data-count="title">0 characters</span><span>Recommended: 50–60 characters (max ~580px)</span></div>
    </div>

    <div class="field">
      <div class="label-row"><label>URL slug</label></div>
      <div class="input-group"><span>{{ Str::after($urlBase, '://') }}</span><input data-slug-mirror value="{{ old('slug', $model->slug) }}" placeholder="auto-generated-from-title"></div>
      <div class="hint">Short, lowercase, hyphenated — include your focus keyphrase. Changing it later auto-creates a 301 redirect.</div>
    </div>

    <div class="field">
      <div class="label-row"><label for="meta_description">Meta description</label><button type="button" class="gen-btn" data-gen="description">✨ Generate</button></div>
      <textarea id="meta_description" name="meta_description" rows="3" placeholder="A compelling summary that makes searchers click (120–160 characters)" data-seo="description" maxlength="500">{{ old('meta_description', $model->meta_description) }}</textarea>
      <div class="meter"><i data-meter="description"></i></div>
      <div class="meter-row"><span data-count="description">0 characters</span><span>Recommended: 120–160 characters</span></div>
    </div>
  </div>

  {{-- ANALYSIS --}}
  <div class="seo-pane" id="seo-analysis">
    <div class="checks-group"><h4>SEO analysis <span data-group-score="seo"></span></h4><ul class="checks" data-checks="seo"></ul></div>
    <div class="checks-group"><h4>Readability <span data-group-score="read"></span></h4><ul class="checks" data-checks="read"></ul></div>
    @if($type === 'product')<div class="checks-group"><h4>Product SEO (Google Shopping) <span data-group-score="product"></span></h4><ul class="checks" data-checks="product"></ul></div>@endif
  </div>

  {{-- SOCIAL --}}
  <div class="seo-pane" id="seo-social">
    <div class="row">
      <div>
        <div class="field"><label for="og_title">Social title (Facebook, WhatsApp, LinkedIn)</label><input id="og_title" name="og_title" value="{{ old('og_title', $model->og_title) }}" placeholder="Defaults to SEO title" data-seo="og_title"></div>
        <div class="field"><label for="og_description">Social description</label><textarea id="og_description" name="og_description" rows="3" placeholder="Defaults to meta description" data-seo="og_description">{{ old('og_description', $model->og_description) }}</textarea></div>
        @if($full)
        <div class="field"><label for="twitter_title">X / Twitter title</label><input id="twitter_title" name="twitter_title" value="{{ old('twitter_title', $model->twitter_title) }}" placeholder="Defaults to social title"></div>
        <div class="field"><label for="twitter_description">X / Twitter description</label><textarea id="twitter_description" name="twitter_description" rows="2" placeholder="Defaults to social description">{{ old('twitter_description', $model->twitter_description) }}</textarea></div>
        @endif
        <div class="field"><label>Social image (1200×630 recommended)</label>
          <label class="img-drop"><input type="file" name="og_image_file" accept="image/*" data-og-file>Upload custom social image<br><small>Defaults to the featured image</small></label>
          @if($ogImage)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_og_image" value="1"> Remove current social image</label>@endif
        </div>
      </div>
      <div>
        <div class="lbl">Facebook / WhatsApp preview</div>
        <div class="social-card"><div class="im" data-og-preview style="{{ $ogImage ? "background-image:url('$ogImage')" : '' }}" data-og-current="{{ $ogImage }}"></div><div class="tx"><small>{{ parse_url(url('/'), PHP_URL_HOST) }}</small><b data-og-title></b><p data-og-desc></p></div></div>
        <div class="lbl" style="margin-top:16px">X (Twitter) preview</div>
        <div class="social-card tw"><div class="im" data-og-preview style="{{ $ogImage ? "background-image:url('$ogImage')" : '' }}"></div><div class="tx"><b data-og-title></b><small>{{ parse_url(url('/'), PHP_URL_HOST) }}</small></div></div>
      </div>
    </div>
  </div>

  @if($full)
  {{-- SCHEMA --}}
  <div class="seo-pane" id="seo-schema">
    <div class="row-3">
      <div class="field"><label for="schema_type">Schema type</label>
        <select id="schema_type" name="schema_type">@foreach(['Product', 'IndividualProduct', 'ProductGroup'] as $s)<option @selected(old('schema_type', $model->schema_type) === $s)>{{ $s }}</option>@endforeach</select></div>
      <div class="field"><label for="gtin">GTIN / EAN / Barcode</label><input id="gtin" name="gtin" value="{{ old('gtin', $model->gtin) }}" placeholder="e.g. 0769915190229" data-seo="gtin"></div>
      <div class="field"><label for="mpn">MPN</label><input id="mpn" name="mpn" value="{{ old('mpn', $model->mpn) }}" placeholder="Manufacturer part no." data-seo="mpn"></div>
    </div>
    <p class="hint">Structured data helps Google show price, stock, ratings and brand directly in search results (rich snippets) and Google Shopping. Generated automatically from your product data:</p>
    <div class="code" data-schema-preview></div>
    <p class="hint">Test it with <a class="link" href="https://search.google.com/test/rich-results" target="_blank" rel="noopener">Google Rich Results Test</a> after publishing.</p>
  </div>

  {{-- FAQ --}}
  <div class="seo-pane" id="seo-faq">
    <p class="hint" style="margin-top:0">FAQs appear on the product page and are added as <b>FAQPage schema</b> — great for long-tail searches like “is this safe for sensitive skin?”.</p>
    <div data-faq-list>
      @foreach(old('faqs', $model->faqs ?? []) as $i => $f)
        <div class="repeater-row" data-faq-row>
          <button type="button" class="link-danger rm-row" data-rm-row>Remove</button>
          <div class="field"><label>Question</label><input name="faqs[{{ $i }}][q]" value="{{ $f['q'] ?? '' }}"></div>
          <div class="field" style="margin:0"><label>Answer</label><textarea name="faqs[{{ $i }}][a]" rows="2">{{ $f['a'] ?? '' }}</textarea></div>
        </div>
      @endforeach
    </div>
    <button type="button" class="btn btn-light btn-sm" data-add-faq>+ Add FAQ</button>
  </div>
  @endif

  {{-- ADVANCED --}}
  <div class="seo-pane" id="seo-advanced">
    <div class="row">
      <div>
        <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="noindex" value="1" @checked(! old('robots_index', $model->robots_index ?? true)) data-seo="noindex"><i></i> Hide from search engines (noindex)</label>
        <label class="switch"><input type="checkbox" name="nofollow" value="1" @checked(! old('robots_follow', $model->robots_follow ?? true))><i></i> Don't follow links on this page (nofollow)</label>
        <p class="hint">Noindex pages are also removed from the XML sitemap.</p>
      </div>
      <div class="field"><label for="canonical_url">Canonical URL</label><input id="canonical_url" name="canonical_url" type="url" value="{{ old('canonical_url', $model->canonical_url) }}" placeholder="Leave empty to use this page's own URL"><div class="hint">Only set this if the same content exists at another URL.</div></div>
    </div>
  </div>
</div>
