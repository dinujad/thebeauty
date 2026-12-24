<div class="qv-grid">
  <div class="qv-img"><img src="{{ $product->image_url }}" alt="{{ $product->image_alt }}"></div>
  <div class="qv-info pinfo">
    @if($product->brand)<a href="{{ $product->brand->url }}" class="brand-link">{{ $product->brand->name }}</a>@endif
    <h2 style="font-size:1.7rem;margin:8px 0 12px">{{ $product->name }}</h2>
    @if($product->rating_count)<div style="margin-bottom:12px">@include('partials.stars', ['rating' => $product->rating_avg, 'count' => $product->rating_count])</div>@endif
    @if($product->short_description)<p class="short-desc">{{ str_limit_words($product->short_description, 35) }}</p>@endif
    @include('product._buybox', ['product' => $product])
    <a href="{{ $product->url }}" class="link-arrow" style="margin-top:16px">View full details <svg class="icon" width="16"><use href="#i-arrow"/></svg></a>
  </div>
</div>
