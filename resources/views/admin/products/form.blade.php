@extends('admin.layout')
@section('title', $product->exists ? 'Edit product' : 'Add new product')

@section('content')
@php
  $p = $product;
  $selectedCats = old('categories', $p->exists ? $p->categories->pluck('id')->all() : []);
  $tags = old('tags', $p->exists ? $p->tags->pluck('name')->implode(', ') : '');
  $attrs = old('attributes', $p->exists ? $p->productAttributes->map(fn ($a) => ['name' => $a->name, 'values' => implode(' | ', $a->values), 'visible' => $a->visible, 'variation' => $a->used_for_variations])->all() : []);
  $variations = $p->exists ? $p->variations : collect();
@endphp

<div class="page-head">
  <h1>{{ $p->exists ? 'Edit product' : 'Add new product' }}</h1>
  <div style="display:flex;gap:8px">
    @if($p->exists)
      <a href="{{ $p->url }}" target="_blank" class="btn btn-light btn-sm">↗ View product</a>
      <form method="post" action="{{ route('admin.products.duplicate', $p) }}">@csrf<button class="btn btn-light btn-sm">Duplicate</button></form>
    @endif
    <a href="{{ route('admin.products.create') }}" class="btn btn-light btn-sm">+ Add new</a>
  </div>
</div>

<form method="post" enctype="multipart/form-data" action="{{ $p->exists ? route('admin.products.update', $p) : route('admin.products.store') }}" id="productForm" data-seo-form>
  @csrf
  @if($p->exists) @method('PUT') @endif

  <div class="editor">
    {{-- ============ MAIN COLUMN ============ --}}
    <div>
      <div class="card"><div class="card-b">
        <input class="input input-lg" name="name" id="name" value="{{ old('name', $p->name) }}" placeholder="Product name" required autofocus data-slug-source>
        <div class="permalink">Permalink: <span>{{ url('/product') }}/</span><input name="slug" id="slug" value="{{ old('slug', $p->slug) }}" data-slug-input data-slug-type="product" data-id="{{ $p->id }}"></div>
      </div></div>

      <div class="card">
        <div class="card-h"><h3>Product description</h3><span class="link-muted" data-wordcount="description">0 words</span></div>
        <div class="card-b">
          <div data-rich="description" data-placeholder="Describe the product: benefits, key ingredients, who it's for, results… Use H2/H3 subheadings and include your focus keyphrase naturally."></div>
          <textarea name="description" hidden>{{ old('description', $p->description) }}</textarea>
        </div>
      </div>

      {{-- Product data (WooCommerce-style) --}}
      <div class="card">
        <div class="card-h">
          <div class="pdata-head">
            <h3>Product data —</h3>
            <select name="type" class="input" data-product-type>
              <option value="simple" @selected(old('type', $p->type) === 'simple')>Simple product</option>
              <option value="variable" @selected(old('type', $p->type) === 'variable')>Variable product (shades / sizes)</option>
            </select>
          </div>
        </div>
        <div class="pdata">
          <div class="pdata-tabs">
            <button type="button" class="active" data-pdata="general"><svg class="icon"><use href="#i-cash"/></svg>General</button>
            <button type="button" data-pdata="inventory"><svg class="icon"><use href="#i-box"/></svg>Inventory</button>
            <button type="button" data-pdata="shipping"><svg class="icon"><use href="#i-truck"/></svg>Shipping</button>
            <button type="button" data-pdata="linked"><svg class="icon"><use href="#i-return"/></svg>Linked products</button>
            <button type="button" data-pdata="attributes"><svg class="icon"><use href="#i-filter"/></svg>Attributes</button>
            <button type="button" data-pdata="variations" data-variable-only><svg class="icon"><use href="#i-sparkle"/></svg>Variations</button>
            <button type="button" data-pdata="beauty"><svg class="icon"><use href="#i-leaf"/></svg>Beauty info</button>
            <button type="button" data-pdata="advanced"><svg class="icon"><use href="#i-shield"/></svg>Advanced</button>
          </div>
          <div>
            {{-- General --}}
            <div class="pdata-pane active" id="pdata-general">
              <div data-simple-only>
                <div class="row">
                  <div class="field"><label for="regular_price">Regular price ({{ setting('currency_symbol', 'Rs') }})</label><input id="regular_price" type="number" step="0.01" min="0" name="regular_price" value="{{ old('regular_price', $p->regular_price ?: '') }}" data-seo="price"></div>
                  <div class="field"><label for="sale_price">Sale price ({{ setting('currency_symbol', 'Rs') }}) <a href="#" class="link" style="font-weight:400;font-size:.8rem" data-toggle-schedule>Schedule</a></label><input id="sale_price" type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $p->sale_price) }}"><div class="hint" data-discount-hint></div></div>
                </div>
                <div class="row" data-schedule @if(! old('sale_starts_at', $p->sale_starts_at) && ! old('sale_ends_at', $p->sale_ends_at)) hidden @endif>
                  <div class="field"><label>Sale starts</label><input type="datetime-local" name="sale_starts_at" value="{{ old('sale_starts_at', $p->sale_starts_at?->format('Y-m-d\TH:i')) }}"></div>
                  <div class="field"><label>Sale ends</label><input type="datetime-local" name="sale_ends_at" value="{{ old('sale_ends_at', $p->sale_ends_at?->format('Y-m-d\TH:i')) }}"></div>
                </div>
              </div>
              <div data-variable-only class="alert" style="background:var(--blush-soft)">Prices for variable products are set per variation in the <b>Variations</b> tab.</div>
              <div class="row">
                <div class="field"><label>Tax status</label><select name="tax_status"><option value="taxable" @selected($p->tax_status === 'taxable')>Taxable</option><option value="none" @selected($p->tax_status === 'none')>None</option></select></div>
                <div class="field"><label for="badge">Product badge</label><input id="badge" name="badge" value="{{ old('badge', $p->badge) }}" placeholder="e.g. New, Best Seller, Vegan" list="badgeList"><datalist id="badgeList"><option>New</option><option>Best Seller</option><option>Vegan</option><option>Limited Edition</option><option>Cruelty Free</option></datalist></div>
              </div>
            </div>

            {{-- Inventory --}}
            <div class="pdata-pane" id="pdata-inventory">
              <div class="row">
                <div class="field"><label for="sku">SKU</label><input id="sku" name="sku" value="{{ old('sku', $p->sku) }}" placeholder="Unique stock keeping unit" data-seo="sku"></div>
                <div class="field"><label>Stock status</label><select name="stock_status">@foreach(['instock' => 'In stock', 'outofstock' => 'Out of stock', 'onbackorder' => 'On backorder'] as $k => $l)<option value="{{ $k }}" @selected(old('stock_status', $p->stock_status) === $k)>{{ $l }}</option>@endforeach</select></div>
              </div>
              <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="manage_stock" value="1" @checked(old('manage_stock', $p->manage_stock)) data-manage-stock><i></i> Track stock quantity for this product</label>
              <div class="row" data-stock-fields>
                <div class="field"><label>Quantity</label><input type="number" name="stock_quantity" value="{{ old('stock_quantity', $p->stock_quantity) }}"></div>
                <div class="field"><label>Allow backorders?</label><select name="backorders">@foreach(['no' => 'Do not allow', 'notify' => 'Allow, but notify customer', 'yes' => 'Allow'] as $k => $l)<option value="{{ $k }}" @selected(old('backorders', $p->backorders) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label>Low stock threshold</label><input type="number" name="low_stock_threshold" min="0" value="{{ old('low_stock_threshold', $p->low_stock_threshold) }}" placeholder="Store-wide: {{ setting('low_stock_threshold', 5) }}"></div>
              </div>
              <label class="switch"><input type="checkbox" name="sold_individually" value="1" @checked(old('sold_individually', $p->sold_individually))><i></i> Sold individually (limit 1 per order)</label>
            </div>

            {{-- Shipping --}}
            <div class="pdata-pane" id="pdata-shipping">
              <div class="field" style="max-width:240px"><label>Weight (kg)</label><input type="number" step="0.001" min="0" name="weight" value="{{ old('weight', $p->weight) }}"></div>
              <div class="lbl">Dimensions (cm)</div>
              <div class="row-3">
                <div class="field"><input type="number" step="0.01" min="0" name="length" placeholder="Length" value="{{ old('length', $p->length) }}"></div>
                <div class="field"><input type="number" step="0.01" min="0" name="width" placeholder="Width" value="{{ old('width', $p->width) }}"></div>
                <div class="field"><input type="number" step="0.01" min="0" name="height" placeholder="Height" value="{{ old('height', $p->height) }}"></div>
              </div>
              <div class="field" style="max-width:300px"><label>Shipping class</label><select name="shipping_class"><option value="">Standard</option>@foreach(['fragile' => 'Fragile (glass)', 'liquid' => 'Liquids', 'bulky' => 'Bulky / gift set'] as $k => $l)<option value="{{ $k }}" @selected(old('shipping_class', $p->shipping_class) === $k)>{{ $l }}</option>@endforeach</select></div>
            </div>

            {{-- Linked --}}
            <div class="pdata-pane" id="pdata-linked">
              @foreach(['upsell_ids' => ['Upsells', 'Shown on the product page as “You may also love” — premium alternatives.'], 'cross_sell_ids' => ['Cross-sells', 'Shown in the cart as “Complete your routine”.']] as $field => [$label, $help])
                <div class="field picker" data-picker="{{ $field }}">
                  <label>{{ $label }}</label>
                  <input class="input" placeholder="Search for a product…" data-picker-input autocomplete="off">
                  <div class="picker-results" data-picker-results></div>
                  <div class="chips" data-picker-chips>
                    @foreach(old($field, $p->$field ?? []) as $id)
                      @if(isset($linked[$id]))<span>{{ $linked[$id]->name }}<input type="hidden" name="{{ $field }}[]" value="{{ $id }}"><button type="button" data-rm-chip>×</button></span>@endif
                    @endforeach
                  </div>
                  <div class="hint">{{ $help }}</div>
                </div>
              @endforeach
            </div>

            {{-- Attributes --}}
            <div class="pdata-pane" id="pdata-attributes">
              <p class="hint" style="margin-top:0">Add attributes such as <b>Shade</b>, <b>Size</b> or <b>Finish</b>. Separate values with <b>|</b>. Tick “Used for variations” to create shade/size options.</p>
              <div data-attr-list>
                @foreach($attrs as $i => $a)
                  <div class="repeater-row" data-attr-row>
                    <button type="button" class="link-danger rm-row" data-rm-row>Remove</button>
                    <div class="row">
                      <div class="field"><label>Name</label><input name="attributes[{{ $i }}][name]" value="{{ $a['name'] }}" placeholder="e.g. Shade" data-attr-name></div>
                      <div class="field"><label>Values</label><input name="attributes[{{ $i }}][values]" value="{{ $a['values'] }}" placeholder="Ruby | Nude | Coral" data-attr-values></div>
                    </div>
                    <label class="check" style="display:inline-flex;margin-right:16px"><input type="checkbox" name="attributes[{{ $i }}][visible]" value="1" @checked($a['visible'] ?? true)> Visible on product page</label>
                    <label class="check" style="display:inline-flex"><input type="checkbox" name="attributes[{{ $i }}][variation]" value="1" @checked($a['variation'] ?? false) data-attr-variation> Used for variations</label>
                  </div>
                @endforeach
              </div>
              <button type="button" class="btn btn-light btn-sm" data-add-attr>+ Add attribute</button>
            </div>

            {{-- Variations --}}
            <div class="pdata-pane" id="pdata-variations">
              <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
                <button type="button" class="btn btn-light btn-sm" data-gen-variations>⚡ Generate all variations</button>
                <button type="button" class="btn btn-light btn-sm" data-add-variation>+ Add variation</button>
                <span class="hint" style="align-self:center">Save attributes marked “Used for variations” first, or generate from the Attributes tab.</span>
              </div>
              <div data-var-list>
                @foreach($variations as $i => $v)
                  @include('admin.products._variation', ['i' => $i, 'v' => $v, 'varAttrs' => $p->productAttributes->where('used_for_variations', true)])
                @endforeach
              </div>
            </div>

            {{-- Beauty info --}}
            <div class="pdata-pane" id="pdata-beauty">
              <div class="row">
                <div class="field"><label>Size / volume</label><input name="size" value="{{ old('size', $p->size) }}" placeholder="e.g. 30ml"></div>
                <div class="field"><label>Country of origin</label><input name="country_of_origin" value="{{ old('country_of_origin', $p->country_of_origin) }}" placeholder="e.g. South Korea" list="countries"><datalist id="countries"><option>United Kingdom</option><option>South Korea</option><option>USA</option><option>France</option><option>Japan</option><option>Canada</option><option>India</option><option>Sri Lanka</option></datalist></div>
              </div>
              <div class="lbl">Skin types</div>
              <div style="display:flex;flex-wrap:wrap;gap:4px 16px;margin-bottom:14px">
                @foreach(\App\Models\Product::SKIN_TYPES as $s)<label class="check"><input type="checkbox" name="skin_types[]" value="{{ $s }}" @checked(in_array($s, old('skin_types', $p->skin_types ?? [])))> {{ $s }}</label>@endforeach
              </div>
              <div class="lbl">Skin concerns</div>
              <div style="display:flex;flex-wrap:wrap;gap:4px 16px;margin-bottom:14px">
                @foreach(\App\Models\Product::CONCERNS as $s)<label class="check"><input type="checkbox" name="concerns[]" value="{{ $s }}" @checked(in_array($s, old('concerns', $p->concerns ?? [])))> {{ $s }}</label>@endforeach
              </div>
              <div class="field"><label>How to use</label><div data-rich="how_to_use" class="editor-sm" data-placeholder="Step-by-step usage instructions"></div><textarea name="how_to_use" hidden>{{ old('how_to_use', $p->how_to_use) }}</textarea></div>
              <div class="field"><label>Ingredients (INCI)</label><div data-rich="ingredients" class="editor-sm" data-placeholder="Aqua, Niacinamide, …"></div><textarea name="ingredients" hidden>{{ old('ingredients', $p->ingredients) }}</textarea></div>
            </div>

            {{-- Advanced --}}
            <div class="pdata-pane" id="pdata-advanced">
              <div class="field"><label>Purchase note</label><textarea name="purchase_note" rows="3" placeholder="Note sent to the customer after purchase">{{ old('purchase_note', $p->purchase_note) }}</textarea></div>
              <div class="field" style="max-width:200px"><label>Menu order</label><input type="number" name="menu_order" value="{{ old('menu_order', $p->menu_order) }}"><div class="hint">Lower numbers show first in “Featured” sorting.</div></div>
              <label class="switch"><input type="checkbox" name="reviews_allowed" value="1" @checked(old('reviews_allowed', $p->reviews_allowed))><i></i> Enable reviews</label>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Product short description</h3><span class="link-muted">Shown next to the price — 2–3 benefit-led sentences</span></div>
        <div class="card-b"><textarea name="short_description" rows="4" class="input" placeholder="Brief summary that sells the product…">{{ old('short_description', $p->short_description) }}</textarea></div>
      </div>

      @include('admin.partials.seo-box', ['model' => $p, 'type' => 'product', 'urlBase' => url('/product').'/', 'full' => true])
    </div>

    {{-- ============ SIDEBAR ============ --}}
    <div class="editor-side">
      <div class="card">
        <div class="card-h"><h3>Publish</h3><div class="score-ring sm" data-score-ring><span data-score-text>{{ (int) $p->seo_score }}</span></div></div>
        <div class="card-b">
          <div class="field"><label>Status</label><select name="status">@foreach(['published' => 'Published', 'draft' => 'Draft', 'pending' => 'Pending review'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $p->status) === $k)>{{ $l }}</option>@endforeach</select></div>
          <div class="field"><label>Catalog visibility</label><select name="visibility">@foreach(['visible' => 'Shop and search results', 'catalog' => 'Shop only', 'search' => 'Search results only', 'hidden' => 'Hidden'] as $k => $l)<option value="{{ $k }}" @selected(old('visibility', $p->visibility) === $k)>{{ $l }}</option>@endforeach</select></div>
          <div class="field"><label>Publish date</label><input type="datetime-local" name="published_at" value="{{ old('published_at', $p->published_at?->format('Y-m-d\TH:i')) }}"><div class="hint">Set a future date to schedule.</div></div>
          <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $p->is_featured))><i></i> ★ Featured product</label>
          <button class="btn btn-rose btn-block" type="submit">{{ $p->exists ? 'Update product' : 'Publish product' }}</button>
          @if($p->exists)<div style="display:flex;justify-content:space-between;margin-top:12px;font-size:.82rem"><span class="link-muted">Views: {{ $p->views }} · Sold: {{ $p->total_sales }}</span><button type="submit" form="deleteForm" class="link-danger" onclick="return confirm('Delete this product permanently?')">Move to trash</button></div>@endif
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Product categories</h3></div>
        <div class="card-b">
          <input class="input" placeholder="Filter categories…" data-filter-cats style="margin-bottom:8px">
          <div class="cat-box" data-cat-box>
            @foreach($categories as $c)
              <label class="check" style="padding-left: {{ $c->depth * 18 }}px"><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $selectedCats)) data-cat-name="{{ $c->name }}"> {{ $c->name }}</label>
            @endforeach
          </div>
          <a href="{{ route('admin.categories.create') }}" target="_blank" class="link" style="font-size:.85rem;display:inline-block;margin-top:8px">+ Add new category</a>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Brand</h3></div>
        <div class="card-b">
          <select name="brand_id" class="input" data-seo="brand"><option value="">— No brand —</option>@foreach($brands as $b)<option value="{{ $b->id }}" @selected(old('brand_id', $p->brand_id) == $b->id)>{{ $b->name }}</option>@endforeach</select>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Product tags</h3></div>
        <div class="card-b">
          <div class="tag-input" data-tag-input><input placeholder="Add tag + Enter" list="tagList"></div>
          <datalist id="tagList">@foreach($allTags as $t)<option value="{{ $t }}">@endforeach</datalist>
          <input type="hidden" name="tags" value="{{ $tags }}" data-tags-value>
          <div class="hint">Separate with Enter or comma.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Product image</h3></div>
        <div class="card-b">
          <div class="img-preview" data-featured-preview @if(! $p->featured_image) hidden @endif>
            <img src="{{ $p->featured_image ? $p->image_url : '' }}" alt="">
            <button type="button" class="rm" data-remove-featured title="Remove">✕</button>
          </div>
          <input type="hidden" name="remove_featured_image" value="0" data-remove-featured-input>
          <label class="img-drop"><input type="file" name="featured_image_file" accept="image/*" data-featured-file>📷 Set product image<br><small>JPG/PNG/WebP · square 1000×1000 ideal</small></label>
          <div class="field" style="margin-top:10px"><label>Image alt text <button type="button" class="gen-btn" data-gen="alt">✨</button></label><input name="featured_image_alt" value="{{ old('featured_image_alt', $p->featured_image_alt) }}" placeholder="Describe the image (include keyphrase)" data-seo="alt"></div>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Product gallery</h3></div>
        <div class="card-b">
          <div class="gallery-grid" data-gallery>
            @foreach($p->images ?? [] as $img)
              <div class="gi"><img src="{{ $img->url }}" alt=""><input type="hidden" name="gallery[{{ $img->id }}][sort]" value="{{ $img->sort_order }}"><input type="text" name="gallery[{{ $img->id }}][alt]" value="{{ $img->alt }}" placeholder="Alt text" data-seo="gallery-alt"><button type="button" class="rm" data-rm-gallery>✕</button></div>
            @endforeach
          </div>
          <label class="img-drop"><input type="file" name="gallery_files[]" accept="image/*" multiple data-gallery-files>➕ Add gallery images</label>
        </div>
      </div>
    </div>
  </div>
</form>

@if($p->exists)<form id="deleteForm" method="post" action="{{ route('admin.products.destroy', $p) }}">@csrf @method('DELETE')</form>@endif

<template id="tplAttr">
  <div class="repeater-row" data-attr-row>
    <button type="button" class="link-danger rm-row" data-rm-row>Remove</button>
    <div class="row">
      <div class="field"><label>Name</label><input name="attributes[__i__][name]" placeholder="e.g. Shade" data-attr-name></div>
      <div class="field"><label>Values</label><input name="attributes[__i__][values]" placeholder="Ruby | Nude | Coral" data-attr-values></div>
    </div>
    <label class="check" style="display:inline-flex;margin-right:16px"><input type="checkbox" name="attributes[__i__][visible]" value="1" checked> Visible on product page</label>
    <label class="check" style="display:inline-flex"><input type="checkbox" name="attributes[__i__][variation]" value="1" data-attr-variation> Used for variations</label>
  </div>
</template>
<template id="tplFaq">
  <div class="repeater-row" data-faq-row>
    <button type="button" class="link-danger rm-row" data-rm-row>Remove</button>
    <div class="field"><label>Question</label><input name="faqs[__i__][q]"></div>
    <div class="field" style="margin:0"><label>Answer</label><textarea name="faqs[__i__][a]" rows="2"></textarea></div>
  </div>
</template>
@endsection
