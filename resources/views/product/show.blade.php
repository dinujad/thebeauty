@extends('layouts.app')

@section('content')
@php $images = $product->allImages(); $reviews = $product->approvedReviews; @endphp
<div class="container" style="padding-top:22px">@include('partials.crumbs')</div>

<div class="container pdp">
  <div class="gallery">
    <div class="thumbs">
      @foreach($images as $i => $img)
        <button type="button" class="{{ $i === 0 ? 'active' : '' }}" data-src="{{ $img['url'] }}" data-alt="{{ $img['alt'] }}" aria-label="Image {{ $i + 1 }}"><img src="{{ $img['url'] }}" alt="" loading="lazy" width="86" height="86"></button>
      @endforeach
    </div>
    <div class="main-img">
      <img src="{{ $images[0]['url'] }}" alt="{{ $images[0]['alt'] }}" width="800" height="800" fetchpriority="high">
      <div class="badges">
        @if($product->discount_percent)<span class="tag tag-sale">-{{ $product->discount_percent }}%</span>@endif
        @if($product->badge)<span class="tag tag-gold">{{ $product->badge }}</span>@endif
      </div>
    </div>
  </div>

  <div class="pinfo">
    @if($product->brand)<a href="{{ $product->brand->url }}" class="brand-link">{{ $product->brand->name }}</a>@endif
    <h1>{{ $product->name }}</h1>
    <div class="pmeta">
      @if($product->rating_count)
        <a href="#product-tabs" data-goto-tab="reviews">@include('partials.stars', ['rating' => $product->rating_avg, 'count' => $product->rating_count.' reviews'])</a>
      @else
        <a href="#product-tabs" data-goto-tab="reviews" class="muted">Be the first to review</a>
      @endif
      @if($product->size)<span>· {{ $product->size }}</span>@endif
      @if($product->sku)<span>· SKU: <span data-sku>{{ $product->sku }}</span></span>@endif
    </div>

    @if($product->short_description)<div class="short-desc">{!! nl2br(e(strip_tags($product->short_description))) !!}</div>@endif

    @include('product._buybox', ['product' => $product, 'variationsJson' => $variationsJson])

    <div class="perks">
      <div><svg class="icon"><use href="#i-shield"/></svg>100% authentic</div>
      <div><svg class="icon"><use href="#i-truck"/></svg>{{ setting('free_shipping_threshold') ? 'Free delivery over '.money(setting('free_shipping_threshold')) : 'Island-wide delivery' }}</div>
      <div><svg class="icon"><use href="#i-cash"/></svg>Cash on delivery</div>
    </div>

    <div class="pmeta-list">
      @if($product->categories->count())<div><b>Category:</b> @foreach($product->categories as $c)<a href="{{ $c->url }}">{{ $c->name }}</a>@if(! $loop->last), @endif @endforeach</div>@endif
      @if($product->skin_types)<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b>Skin type:</b> <span class="chips-sm">@foreach($product->skin_types as $s)<span>{{ $s }}</span>@endforeach</span></div>@endif
      @if($product->concerns)<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b>Targets:</b> <span class="chips-sm">@foreach($product->concerns as $s)<span>{{ $s }}</span>@endforeach</span></div>@endif
      @if($product->country_of_origin)<div><b>Origin:</b> {{ $product->country_of_origin }}</div>@endif
      @if($product->tags->count())<div><b>Tags:</b> @foreach($product->tags as $t)<a href="{{ $t->url }}">#{{ $t->name }}</a> @endforeach</div>@endif
    </div>
  </div>
</div>

{{-- Tabs --}}
<section class="container tabs" id="product-tabs">
  <div class="tab-nav" role="tablist">
    <button class="active" data-tab="description">Description</button>
    @if($product->how_to_use)<button data-tab="howto">How to use</button>@endif
    @if($product->ingredients)<button data-tab="ingredients">Ingredients</button>@endif
    @if($product->productAttributes->where('visible', true)->count() || $product->weight)<button data-tab="info">Details</button>@endif
    @if($product->faqs)<button data-tab="faq">FAQs</button>@endif
    <button data-tab="reviews">Reviews ({{ $product->rating_count }})</button>
  </div>

  <div class="tab-pane prose active" id="description">{!! $product->description ?: '<p>'.e($product->short_description).'</p>' !!}</div>
  @if($product->how_to_use)<div class="tab-pane prose" id="howto">{!! $product->how_to_use !!}</div>@endif
  @if($product->ingredients)<div class="tab-pane prose" id="ingredients">{!! $product->ingredients !!}</div>@endif
  @if($product->productAttributes->where('visible', true)->count() || $product->weight)
    <div class="tab-pane" id="info">
      <table class="table">
        @foreach($product->productAttributes->where('visible', true) as $a)<tr><th style="width:200px">{{ $a->name }}</th><td>{{ implode(', ', $a->values) }}</td></tr>@endforeach
        @if($product->size)<tr><th>Size</th><td>{{ $product->size }}</td></tr>@endif
        @if($product->weight)<tr><th>Weight</th><td>{{ rtrim(rtrim($product->weight, '0'), '.') }} kg</td></tr>@endif
        @if($product->length)<tr><th>Dimensions</th><td>{{ (float) $product->length }} × {{ (float) $product->width }} × {{ (float) $product->height }} cm</td></tr>@endif
      </table>
    </div>
  @endif
  @if($product->faqs)
    <div class="tab-pane faq" id="faq">
      @foreach($product->faqs as $f)<details @if($loop->first) open @endif><summary>{{ $f['q'] }}</summary><p>{{ $f['a'] }}</p></details>@endforeach
    </div>
  @endif

  <div class="tab-pane" id="reviews">
    @php $dist = $reviews->countBy('rating'); @endphp
    <div class="review-summary">
      <div class="rs-big"><b>{{ number_format($product->rating_avg, 1) }}</b>@include('partials.stars', ['rating' => $product->rating_avg])<div class="muted" style="font-size:.9rem;margin-top:6px">{{ $product->rating_count }} {{ Str::plural('review', $product->rating_count) }}</div></div>
      <div class="bars">
        @for($s = 5; $s >= 1; $s--)
          @php $n = $dist[$s] ?? 0; @endphp
          <div><small>{{ $s }} star</small><span><i style="width: {{ $reviews->count() ? $n / $reviews->count() * 100 : 0 }}%"></i></span><small>{{ $n }}</small></div>
        @endfor
      </div>
    </div>

    @foreach($reviews as $r)
      <article class="review">
        <header><div>@include('partials.stars', ['rating' => $r->rating])<h4>{{ $r->title ?: 'Lovely product' }}</h4></div><small>{{ $r->created_at->format('M d, Y') }}</small></header>
        <p style="margin:0 0 6px">{{ $r->body }}</p>
        <small><b>{{ $r->name }}</b> @if($r->user_id)<span class="verified">✓ Verified buyer</span>@endif</small>
      </article>
    @endforeach

    @if($product->reviews_allowed)
      <div class="panel" style="margin-top:30px">
        <h3>Write a review</h3>
        <form method="post" action="{{ route('product.review', $product) }}">
          @csrf
          <div class="field"><label>Your rating</label>
            <div class="star-input">@for($s = 5; $s >= 1; $s--)<input type="radio" name="rating" id="star{{ $s }}" value="{{ $s }}" @checked(old('rating', 5) == $s)><label for="star{{ $s }}" title="{{ $s }} stars"><svg><use href="#s-star"/></svg></label>@endfor</div>
          </div>
          <div class="row-2">
            <div class="field"><label for="rv-name">Name *</label><input id="rv-name" name="name" required value="{{ old('name', auth()->user()?->name) }}"></div>
            <div class="field"><label for="rv-email">Email</label><input id="rv-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}"></div>
          </div>
          <div class="field"><label for="rv-title">Review title</label><input id="rv-title" name="title" value="{{ old('title') }}"></div>
          <div class="field"><label for="rv-body">Your review *</label><textarea id="rv-body" name="body" rows="4" required minlength="10">{{ old('body') }}</textarea>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
          <button class="btn btn-rose">Submit review</button>
        </form>
      </div>
    @endif
  </div>
</section>

@if($upsells->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Upgrade your routine', 'title' => 'You may also <em>love</em>'])
  @include('partials.carousel', ['products' => $upsells])
</section>
@endif

@if($related->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Complete the look', 'title' => 'Related <em>Products</em>'])
  @include('partials.carousel', ['products' => $related])
</section>
@endif

<div class="sticky-buy">
  <div class="container">
    <img src="{{ $product->image_url }}" alt="">
    <div class="t"><b>{{ $product->name }}</b><span class="muted">{{ money($product->price) }}</span></div>
    <button class="btn btn-rose btn-sm" onclick="document.querySelector('.buy-row').scrollIntoView({behavior:'smooth',block:'center'})">Add to bag</button>
  </div>
</div>
@endsection
