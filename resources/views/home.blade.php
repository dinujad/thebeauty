@extends('layouts.app')

@section('content')
<h1 class="sr-only">{{ setting('site_name') }} – {{ setting('site_tagline', 'Authentic beauty & cosmetics online in Sri Lanka') }}</h1>

{{-- Hero --}}
@php
  $isFullHero = $heroes->isNotEmpty() && $heroes->every(fn ($b) => $b->theme === 'image');
@endphp
<section class="hero {{ $isFullHero ? 'hero-full' : 'container' }}" aria-label="Featured">
  <span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="hero-track">
    @forelse($heroes as $i => $b)
      @if($b->theme === 'image')
      <a href="{{ $b->link ?: route('shop') }}" class="slide slide-image {{ $i === 0 ? 'active' : '' }}" style="--slide-bg: url('{{ media($b->image) }}')" aria-label="{{ $b->title }}">
        <picture>
          @if($b->mobile_image)<source media="(max-width: 720px)" srcset="{{ media($b->mobile_image) }}">@endif
          <img src="{{ media($b->image) }}" alt="{{ $b->title }}" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif width="1672" height="941">
        </picture>
      </a>
      @continue
      @endif
      <div class="slide {{ $b->theme === 'dark' ? 'dark' : '' }} {{ $i === 0 ? 'active' : '' }}">
        <picture>
          @if($b->mobile_image)<source media="(max-width: 720px)" srcset="{{ media($b->mobile_image) }}">@endif
          <img src="{{ media($b->image) }}" alt="{{ $b->title }}" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif width="1800" height="700">
        </picture>
        <div class="slide-content">
          @if($b->eyebrow)<span class="slide-eyebrow">✦ {{ $b->eyebrow }}</span>@endif
          @if($b->title)<h2>{!! preg_replace('/\*(.+?)\*/', '<em>$1</em>', e($b->title)) !!}</h2>@endif
          @if($b->subtitle)<p>{{ $b->subtitle }}</p>@endif
          @if($b->button_text)<div><a href="{{ $b->link ?: route('shop') }}" class="btn btn-rose">{{ $b->button_text }} <svg class="icon" width="18"><use href="#i-arrow"/></svg></a></div>@endif
        </div>
      </div>
    @empty
      <div class="slide active">
        <img src="https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=1800&q=80" alt="Beauty products" width="1800" height="700">
        <div class="slide-content"><span class="slide-eyebrow">✦ New season</span><h2>Glow like <em>never</em> before</h2><p>Authentic skincare & makeup, delivered island-wide.</p><div><a href="{{ route('shop') }}" class="btn btn-rose">Shop now</a></div></div>
      </div>
    @endforelse
    <span class="hero-progress"></span>
  </div>
  @if($heroes->count() > 1)
    <button class="hero-arrow prev" aria-label="Previous slide"><svg class="icon"><use href="#i-left"/></svg></button>
    <button class="hero-arrow next" aria-label="Next slide"><svg class="icon"><use href="#i-right"/></svg></button>
    <div class="hero-dots">@foreach($heroes as $i => $b)<button class="{{ $i === 0 ? 'active' : '' }}" aria-label="Go to slide {{ $i + 1 }}"></button>@endforeach</div>
  @endif
</section>

{{-- Full-width offer strips --}}
@foreach($strips as $b)
<a href="{{ $b->link ?: route('shop') }}" class="offer-strip reveal" aria-label="{{ $b->title }}">
  <picture>
    @if($b->mobile_image)<source media="(max-width: 720px)" srcset="{{ media($b->mobile_image) }}">@endif
    <img src="{{ media($b->image) }}" alt="{{ $b->title }}" loading="lazy" width="1920" height="203">
  </picture>
</a>
@endforeach

{{-- USPs --}}
<section class="container usps" data-stagger>
  <div class="usp"><span class="usp-icon"><svg class="icon"><use href="#i-shield"/></svg></span><div><b>100% Authentic</b><small>Imported from UK & Korea</small></div></div>
  <div class="usp"><span class="usp-icon"><svg class="icon"><use href="#i-truck"/></svg></span><div><b>Island-wide Delivery</b><small>24h within Colombo</small></div></div>
  <div class="usp"><span class="usp-icon"><svg class="icon"><use href="#i-cash"/></svg></span><div><b>Cash on Delivery</b><small>Pay when it arrives</small></div></div>
  <div class="usp"><span class="usp-icon"><svg class="icon"><use href="#i-gift"/></svg></span><div><b>Free Samples</b><small>With orders over Rs 15,000</small></div></div>
</section>

{{-- Categories --}}
@if($categories->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Explore', 'title' => 'Shop by <em>Category</em>', 'centered' => true])
  <div class="cat-row" data-stagger>
    @foreach($categories as $c)
      <a href="{{ $c->url }}" class="cat-circle"><div class="ring"><div><img src="{{ $c->image_url }}" alt="{{ $c->name }}" loading="lazy" width="128" height="128"></div></div><span>{{ $c->name }}</span></a>
    @endforeach
  </div>
</section>
@endif

{{-- This week's offers --}}
@if($offers->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Limited time', 'title' => "This Week's <em>Offers</em>", 'link' => route('sale')])
  @include('partials.carousel', ['products' => $offers])
</section>
@endif

{{-- Promo tiles --}}
@if($promos->count())
<section class="section container">
  <div class="promos" data-stagger>
    @foreach($promos as $b)
      <a href="{{ $b->link ?: route('shop') }}" class="promo">
        <img src="{{ media($b->image) }}" alt="{{ $b->title }}" loading="lazy">
        <div>@if($b->eyebrow)<small>{{ $b->eyebrow }}</small>@endif<h3>{{ $b->title }}</h3><span class="btn btn-light btn-sm">{{ $b->button_text ?: 'Shop now' }}</span></div>
      </a>
    @endforeach
  </div>
</section>
@endif

{{-- Best sellers --}}
@if($bestSellers->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Customer favourites', 'title' => 'Best <em>Sellers</em>', 'link' => route('shop', ['sort' => 'popular'])])
  @include('partials.carousel', ['products' => $bestSellers])
</section>
@endif

{{-- Feature / countdown --}}
<section class="section container">
  <div class="feature reveal">
    <div class="feature-media"><img src="https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=1200&q=80" alt="Glowing skincare routine" loading="lazy"></div>
    <div class="feature-body">
      <span class="eyebrow" style="color:var(--rose-light)">Beauty Clearance Sale</span>
      <h2>Your favourite brands at up to <em>50% off</em></h2>
      <p style="opacity:.8">Stock up on cult skincare, makeup and haircare before the offer ends. Limited quantities available.</p>
      <div class="countdown" data-countdown="{{ now()->endOfWeek()->toIso8601String() }}">
        <div><b>00</b><small>Days</small></div><div><b>00</b><small>Hours</small></div><div><b>00</b><small>Mins</small></div><div><b>00</b><small>Secs</small></div>
      </div>
      <a href="{{ route('sale') }}" class="btn btn-gold">Shop the sale <svg class="icon" width="18"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>

{{-- Skin concerns --}}
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Targeted care', 'title' => 'Shop by <em>Skin Concern</em>', 'centered' => true, 'sub' => 'Find the right formula for your skin — curated by our beauty advisors.'])
  @php
    $concernTiles = [
      ['Acne & Blemishes', '1556228578-8c89e6adf883'], ['Hyperpigmentation', '1620916566398-39f1143ab7be'],
      ['Fine Lines & Wrinkles', '1617897903246-719242758050'], ['Dehydration', '1608248597279-f99d160bfcbc'],
      ['Dullness', '1598440947619-2c35fc9aa908'], ['Large Pores', '1612817288484-6f916006741a'],
      ['Redness', '1611930022073-b7a4ba5fcccd'], ['Sun Protection', '1556229010-6c3f2c9ca5f8'],
    ];
  @endphp
  <div class="concerns" data-stagger>
    @foreach($concernTiles as [$label, $img])
      <a href="{{ route('shop', ['concern' => [$label]]) }}" class="concern">
        <img src="https://images.unsplash.com/photo-{{ $img }}?w=600&q=75" alt="{{ $label }} skincare" loading="lazy">
        <span>{{ $label }} <svg class="icon" width="18"><use href="#i-arrow"/></svg></span>
      </a>
    @endforeach
  </div>
</section>

{{-- New arrivals --}}
@if($newArrivals->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Just landed', 'title' => "What's <em>New</em>", 'link' => route('new')])
  <div class="grid cols-5" data-stagger>
    @foreach($newArrivals as $p)@include('partials.product-card', ['p' => $p])@endforeach
  </div>
</section>
@endif

{{-- Brands --}}
@if($brands->count())
<section class="section">
  <div class="container">@include('partials.section-head', ['eyebrow' => 'Trusted names', 'title' => 'Our <em>Brands</em>', 'link' => route('brands'), 'linkText' => 'All brands'])</div>
  <div class="brands-marquee"><div class="track">
    @foreach([1, 2] as $dup)
      @foreach($brands as $b)
        <a href="{{ $b->url }}" class="brand-pill" @if($dup === 2) aria-hidden="true" tabindex="-1" @endif>@if($b->logo)<img src="{{ $b->logo_url }}" alt="{{ $b->name }}" loading="lazy">@else{{ $b->name }}@endif</a>
      @endforeach
    @endforeach
  </div></div>
</section>
@endif

{{-- Testimonials --}}
@if($testimonials->count())
<section class="section">
  <div class="testimonials">
    <span class="blob blob-1" style="opacity:.35"></span><span class="blob blob-2" style="opacity:.35"></span>
    <div class="container">
      @include('partials.section-head', ['eyebrow' => 'Love notes', 'title' => 'What our <em>customers</em> say', 'centered' => true])
      <div class="carousel reveal">
        <button class="car-btn prev" aria-label="Previous"><svg class="icon"><use href="#i-left"/></svg></button>
        <div class="carousel-track">
          @foreach($testimonials as $t)
            <figure class="tcard" style="margin:0">
              @include('partials.stars', ['rating' => $t->rating])
              <q>{{ $t->body }}</q>
              <figcaption class="who"><span class="avatar">{{ mb_substr($t->name, 0, 1) }}</span><div><b>{{ $t->name }}</b><small>{{ $t->location ?: 'Verified buyer' }}</small></div></figcaption>
            </figure>
          @endforeach
        </div>
        <button class="car-btn next" aria-label="Next"><svg class="icon"><use href="#i-right"/></svg></button>
      </div>
    </div>
  </div>
</section>
@endif

{{-- Blog --}}
@if($posts->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Beautiful everyday', 'title' => 'From the <em>Beauty Blog</em>', 'link' => route('blog'), 'linkText' => 'View all posts'])
  <div class="grid cols-3" data-stagger>
    @foreach($posts as $post)
      <a href="{{ $post->url }}" class="post-card">
        <div class="pm"><img src="{{ $post->image_url }}" alt="{{ $post->title }}" loading="lazy"></div>
        <div class="pb"><small>{{ optional($post->published_at)->format('M d, Y') }} · {{ $post->author ?: 'Beauty Team' }}</small><h3>{{ $post->title }}</h3><p>{{ str_limit_words($post->excerpt ?: $post->content, 20) }}</p><span class="link-arrow">Read more <svg class="icon" width="16"><use href="#i-arrow"/></svg></span></div>
      </a>
    @endforeach
  </div>
</section>
@endif

{{-- SEO text --}}
@if(setting('home_seo_text'))
<section class="section container">
  <div class="seo-text reveal">
    <div class="inner prose">{!! setting('home_seo_text') !!}</div>
    <button class="link-arrow" data-toggle style="margin-top:12px">Read more</button>
  </div>
</section>
@endif

{{-- Newsletter --}}
<section class="section container">
  <div class="newsletter reveal">
    <div>
      <span class="eyebrow" style="color:#fff">Join the glow club</span>
      <h2>Get 10% off your first order</h2>
      <p style="margin:0;opacity:.9">Be first to hear about new launches, exclusive offers and beauty tips.</p>
    </div>
    <div>
      <form action="{{ route('newsletter') }}" method="post" data-newsletter>
        @csrf
        <label for="nl-email" class="sr-only">Email address</label>
        <input id="nl-email" type="email" name="email" placeholder="Your email address" required>
        <button class="btn" type="submit">Subscribe</button>
      </form>
      <small>By subscribing you agree to receive marketing emails. Unsubscribe anytime.</small>
    </div>
  </div>
</section>
@endsection
