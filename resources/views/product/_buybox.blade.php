@php
  $variable = $product->type === 'variable';
  $vjson = $variationsJson ?? $product->activeVariations()->values()->map(fn ($v) => [
      'id' => $v->id, 'options' => $v->options, 'price' => money($v->price), 'instalment' => money(\App\Support\Instalments::amount((float) $v->price)),
      'regular' => $v->price < $v->regular_price ? money($v->regular_price) : null, 'in_stock' => $v->inStock(), 'sku' => $v->sku,
      'image' => $v->image ? media($v->image) : null,
      'discount' => $v->price < $v->regular_price ? round(($v->regular_price - $v->price) / $v->regular_price * 100) : null,
  ]);
  $varAttrs = $product->productAttributes->where('used_for_variations', true);
  $swatchMap = $product->activeVariations()->mapWithKeys(fn ($v) => [collect($v->options)->first() => $v->swatch_color])->filter();
  $inStock = $product->inStock();
  $maxQty = (! $variable && $product->manage_stock && $product->backorders === 'no') ? max(1, $product->stock_quantity) : 99;
@endphp

<div class="pprice {{ $product->compare_price ? 'on-sale' : '' }}" data-price>
  <span class="now">{{ $variable && $product->max_price > $product->price ? money($product->price).' – '.money($product->max_price) : money($product->price) }}</span>
  @if($product->compare_price && ! $variable)<del>{{ money($product->compare_price) }}</del><span class="save">Save {{ $product->discount_percent }}%</span>@endif
</div>
@if($product->price > 0 && ($providers = \App\Support\Instalments::providers()))
  <div class="koko-box">
    <span>Pay in 3 interest-free instalments of <b data-instalment>{{ money(\App\Support\Instalments::amount($product->price)) }}</b> with</span>
    <span class="logos">@foreach($providers as $provider)<img src="{{ asset('assets/img/payments/'.$provider['logo']) }}" alt="{{ $provider['name'] }}" width="{{ $provider['width'] }}" height="{{ $provider['height'] }}">@endforeach</span>
  </div>
@endif

<div style="margin-bottom:18px">
  @if(! $inStock)<span class="stock out" data-stock>Out of stock</span>
  @elseif(! $variable && $product->isLowStock())<span class="stock low" data-stock>Hurry! Only {{ $product->stock_quantity }} left</span>
  @else<span class="stock" data-stock>In stock — ready to ship</span>@endif
</div>

<form data-add-to-cart @if($variable) data-variable="1" data-variations="{{ $vjson->toJson() }}" @endif>
  <input type="hidden" name="product_id" value="{{ $product->id }}">
  @if($variable)
    <input type="hidden" name="variation_id" value="">
    @foreach($varAttrs as $attr)
      <div class="opt-group" data-attr="{{ $attr->name }}">
        <label>{{ $attr->name }} <span></span></label>
        <div class="opts-pills">
          @foreach($attr->values as $val)
            @php $sw = $loop->parent->first ? ($swatchMap[$val] ?? null) : null; @endphp
            <button type="button" class="opt {{ $sw ? 'swatch' : '' }}" data-value="{{ $val }}" @if($sw) style="background: {{ $sw }}" title="{{ $val }}" aria-label="{{ $val }}" @endif>@unless($sw){{ $val }}@endunless</button>
          @endforeach
        </div>
      </div>
    @endforeach
  @endif

  <div class="buy-row">
    @unless($product->sold_individually)
      <div class="qty"><button type="button" data-step="-1" aria-label="Decrease quantity">−</button><input type="number" name="qty" value="1" min="1" max="{{ $maxQty }}" aria-label="Quantity"><button type="button" data-step="1" aria-label="Increase quantity">+</button></div>
    @endunless
    <button class="btn btn-rose" type="submit" @disabled(! $inStock)><svg class="icon" width="18"><use href="#i-bag"/></svg> {{ $inStock ? 'Add to bag' : 'Sold out' }}</button>
    <button type="button" class="wish-lg {{ wishlist()->has($product->id) ? 'active' : '' }}" data-wishlist="{{ $product->id }}" aria-label="Add to wishlist"><svg class="icon"><use href="#i-heart"/></svg></button>
  </div>
  @if($inStock)<button class="btn btn-block" type="submit" name="buy_now" value="1">Buy it now</button>@endif
</form>
