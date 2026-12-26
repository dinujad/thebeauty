@php
  $inWish = in_array($p->id, $wishIds ?? wishlist()->ids());
  $hover = $p->hover_image_url;
  $off = $p->discount_percent;
  $swatches = $p->type === 'variable' ? $p->activeVariations()->pluck('swatch_color')->filter()->unique()->take(5) : collect();
@endphp
<article class="card">
  <div class="card-media {{ $hover ? 'has-hover' : '' }}">
    <a href="{{ $p->url }}" aria-label="{{ $p->name }}">
      <img class="img-main" src="{{ $p->image_url }}" alt="{{ $p->image_alt }}" loading="lazy" width="600" height="600">
      @if($hover)<img class="img-hover" src="{{ $hover }}" alt="" loading="lazy" width="600" height="600">@endif
    </a>
    <div class="badges">
      @if(! $p->inStock())<span class="tag tag-out">Sold out</span>
      @elseif($off)<span class="tag tag-sale">-{{ $off }}%</span>@endif
      @if($p->badge)<span class="tag {{ str_contains(strtolower($p->badge), 'new') ? 'tag-new' : 'tag-gold' }}">{{ $p->badge }}</span>@endif
    </div>
    <button class="wish {{ $inWish ? 'active' : '' }}" data-wishlist="{{ $p->id }}" aria-label="Add {{ $p->name }} to wishlist"><svg class="icon" width="18"><use href="#i-heart"/></svg></button>
    <button class="qv" data-quick-view="{{ route('product.quick', $p) }}" aria-label="Quick view {{ $p->name }}"><svg class="icon" width="18"><use href="#i-eye"/></svg></button>
  </div>
  <div class="card-body">
    @if($p->brand)<span class="card-brand">{{ $p->brand->name }}</span>@endif
    <h3 class="card-title"><a href="{{ $p->url }}">{{ $p->name }}</a></h3>
    @if($p->rating_count)@include('partials.stars', ['rating' => $p->rating_avg, 'count' => $p->rating_count])@endif
    @if($swatches->count())<div class="swatches">@foreach($swatches as $c)<i style="background:{{ $c }}"></i>@endforeach</div>@endif
    <div class="price {{ $p->compare_price ? 'on-sale' : '' }}">
      <span class="now">{{ $p->type === 'variable' && $p->max_price > $p->price ? 'From ' : '' }}{{ money($p->price) }}</span>
      @if($p->compare_price)<del>{{ money($p->compare_price) }}</del>@endif
    </div>
    @include('partials.koko-instalment', ['amount' => $p->price])
    <div class="card-cta">
      @if($p->type === 'variable' || ! $p->inStock())
        <a href="{{ $p->url }}" class="cart-btn {{ $p->inStock() ? '' : 'is-out' }}"><svg class="icon" width="17"><use href="#i-bag"/></svg><span>{{ $p->inStock() ? 'Choose options' : 'Sold out' }}</span></a>
      @else
        <form data-add-to-cart>
          <input type="hidden" name="product_id" value="{{ $p->id }}">
          <button class="cart-btn" type="submit" aria-label="Add {{ $p->name }} to bag"><svg class="icon" width="17"><use href="#i-bag"/></svg><span>Add to bag</span></button>
        </form>
      @endif
    </div>
  </div>
</article>
