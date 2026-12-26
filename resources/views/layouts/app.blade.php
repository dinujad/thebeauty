<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<script>document.documentElement.classList.add('js')</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#e0457b">
@include('partials.seo-head')
<link rel="icon" href="{{ setting('favicon') ? media(setting('favicon')) : asset('favicon.svg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ filemtime(public_path('assets/css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/theme-clean.css') }}?v={{ filemtime(public_path('assets/css/theme-clean.css')) }}">
@stack('head')
</head>
<body class="@yield('body_class')">
@if(setting('google_tag_manager_id'))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ setting('google_tag_manager_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
@include('partials.sprite')
@php $cartCount = cart()->count(); $wishCount = count(wishlist()->ids()); @endphp

<div class="topbar">
  <div class="container">
    <div class="topbar-marquee"><div>
      @foreach(range(1, 2) as $loopx)
        @foreach(array_filter(array_map('trim', explode('|', setting('topbar_text', 'Free island-wide delivery over Rs 10,000|100% authentic, imported beauty|Cash on delivery available')))) as $msg)
          <span>{{ $msg }}</span>
        @endforeach
      @endforeach
    </div></div>
    <div class="topbar-links">
      @if(setting('contact_phone'))<a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}">☎ {{ setting('contact_phone') }}</a>@endif
      <a href="{{ route('blog') }}">Blog</a>
      <a href="{{ route('contact') }}">Contact</a>
    </div>
  </div>
</div>

<header class="header" id="top">
  <div class="container header-main">
    <button class="hicon menu-toggle" data-open="#menuDrawer" aria-label="Open menu"><svg class="icon"><use href="#i-menu"/></svg></button>
    <a href="{{ url('/') }}" class="logo" aria-label="{{ setting('site_name') }} home">
      @if(setting('logo'))
        <img src="{{ media(setting('logo')) }}" alt="{{ setting('site_name') }}" width="203" height="78">
      @else
        <span class="logo-mark">B</span>
        <span class="logo-text">The <em>Beauty</em><small>{{ setting('site_tagline', 'Authentic Beauty') }}</small></span>
      @endif
    </a>
    <div class="search">
      <form action="{{ route('search') }}" method="get" role="search">
        <label for="q" class="sr-only">Search products</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search skincare, makeup, brands…" autocomplete="off">
        <button type="submit" aria-label="Search"><svg class="icon"><use href="#i-search"/></svg></button>
      </form>
      <div class="search-results"></div>
    </div>
    <div class="header-actions">
      <a href="{{ auth()->check() ? route('account.index') : route('login') }}" class="hicon hide-sm" aria-label="Account"><svg class="icon"><use href="#i-user"/></svg></a>
      <a href="{{ route('wishlist') }}" class="hicon" aria-label="Wishlist"><svg class="icon"><use href="#i-heart"/></svg><span class="badge" data-wish-count @if(!$wishCount) hidden @endif>{{ $wishCount }}</span></a>
      <a href="{{ route('cart') }}" class="hicon" data-open="#cartDrawer" aria-label="Shopping bag"><svg class="icon"><use href="#i-bag"/></svg><span class="badge" data-cart-count @if(!$cartCount) hidden @endif>{{ $cartCount }}</span></a>
    </div>
  </div>

  <nav class="nav" aria-label="Main">
    <div class="container">
      <ul>
        @foreach($menuCategories as $cat)
          <li class="nav-item">
            <a class="nav-link" href="{{ $cat->url }}">{{ $cat->name }} @if($cat->children->count())<svg class="icon chev"><use href="#i-chev"/></svg>@endif</a>
            @if($cat->children->count())
              <div class="mega"><div class="container mega-inner">
                @foreach($cat->children->chunk((int) ceil($cat->children->count() / 4)) as $col)
                  <div>
                    @foreach($col as $child)
                      <h5><a href="{{ $child->url }}">{{ $child->name }}</a></h5>
                      @if($child->children->count())
                        <ul>@foreach($child->children as $g)<li><a href="{{ $g->url }}">{{ $g->name }}</a></li>@endforeach</ul>
                      @else
                        <ul><li><a href="{{ $child->url }}">Shop all {{ $child->name }}</a></li></ul>
                      @endif
                    @endforeach
                  </div>
                @endforeach
                <a href="{{ $cat->url }}" class="mega-promo">
                  <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" loading="lazy">
                  <div><small>Discover</small><b>{{ $cat->name }}</b><span class="link-arrow" style="color:#fff">Shop now <svg class="icon" width="16"><use href="#i-arrow"/></svg></span></div>
                </a>
              </div></div>
            @endif
          </li>
        @endforeach
        <li class="nav-item"><a class="nav-link" href="{{ route('brands') }}">Brands</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('new') }}">What's New</a></li>
        <li class="nav-item"><a class="nav-link sale" href="{{ route('sale') }}">On Sale ✦</a></li>
      </ul>
    </div>
  </nav>
</header>

<main id="main">
  @yield('content')
</main>

<footer class="footer">
  <div class="container footer-top">
    <div>
      <a href="{{ url('/') }}" class="logo">@if(setting('logo'))<img src="{{ media(setting('logo')) }}" alt="{{ setting('site_name') }}" width="167" height="64" loading="lazy">@else<span class="logo-mark">B</span><span class="logo-text">The <em>Beauty</em><small>{{ setting('site_tagline', 'Authentic Beauty') }}</small></span>@endif</a>
      <p style="margin-top:18px">{{ setting('footer_about', 'Original, authentic beauty & cosmetics imported from the UK, Korea and beyond — delivered to your doorstep anywhere in Sri Lanka.') }}</p>
      <div class="socials">
        @foreach(['facebook', 'instagram', 'tiktok', 'youtube', 'pinterest'] as $s)
          @if(setting('social_'.$s))<a href="{{ setting('social_'.$s) }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($s) }}"><svg><use href="#b-{{ $s }}"/></svg></a>@endif
        @endforeach
      </div>
    </div>
    <div>
      <h4>Shop</h4>
      <ul>
        @foreach($menuCategories->take(6) as $cat)<li><a href="{{ $cat->url }}">{{ $cat->name }}</a></li>@endforeach
        <li><a href="{{ route('sale') }}">Offers</a></li>
      </ul>
    </div>
    <div>
      <h4>Help & Advice</h4>
      <ul>
        @foreach($footerPages as $p)<li><a href="{{ route('page.show', $p->slug) }}">{{ $p->title }}</a></li>@endforeach
        <li><a href="{{ route('contact') }}">Contact Us</a></li>
        <li><a href="{{ route('blog') }}">Beauty Blog</a></li>
      </ul>
    </div>
    <div>
      <h4>My Account</h4>
      <ul>
        <li><a href="{{ route('account.index') }}">My Account</a></li>
        <li><a href="{{ route('cart') }}">Shopping Bag</a></li>
        <li><a href="{{ route('wishlist') }}">Wishlist</a></li>
        <li><a href="{{ route('brands') }}">All Brands</a></li>
        <li><a href="{{ route('new') }}">New Arrivals</a></li>
      </ul>
    </div>
    <div>
      <h4>Get in touch</h4>
      @if(setting('contact_phone'))<div class="contact-line"><svg class="icon" width="18"><use href="#i-phone"/></svg><a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></div>@endif
      @if(setting('contact_email'))<div class="contact-line"><svg class="icon" width="18"><use href="#i-mail"/></svg><a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></div>@endif
      @if(setting('contact_address'))<div class="contact-line"><svg class="icon" width="18"><use href="#i-pin"/></svg><span>{{ setting('contact_address') }}</span></div>@endif
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© {{ date('Y') }} {{ setting('site_name', config('app.name')) }}. All rights reserved.</span>
    <div class="payments" aria-label="Payment methods">
      <span title="Visa"><img src="{{ asset('assets/img/payments/visa.svg') }}" alt="Visa" width="52" height="17" loading="lazy"></span>
      <span title="Mastercard"><img src="{{ asset('assets/img/payments/mastercard.svg') }}" alt="Mastercard" width="34" height="26" loading="lazy"></span>
      <span title="American Express"><img src="{{ asset('assets/img/payments/amex.svg') }}" alt="American Express" width="28" height="28" loading="lazy"></span>
      <span title="Koko: Buy Now Pay Later" class="pay-koko"><img src="{{ asset('assets/img/payments/koko.png') }}" alt="Koko accepted" width="62" height="20" loading="lazy"></span>
      <span title="Mintpay: Buy Now Pay Later"><img src="{{ asset('assets/img/payments/mintpay.png') }}" alt="Mintpay accepted" width="81" height="20" loading="lazy"></span>
      <span title="Cash on Delivery"><img src="{{ asset('assets/img/payments/cod.svg') }}" alt="Cash on Delivery" width="87" height="28" loading="lazy"></span>
    </div>
  </div>
</footer>

{{-- Mobile menu --}}
<aside class="drawer drawer-left" id="menuDrawer" aria-label="Menu">
  <div class="drawer-head"><a href="{{ url('/') }}" class="logo">@if(setting('logo'))<img src="{{ media(setting('logo')) }}" alt="{{ setting('site_name') }}" width="125" height="48">@else<span class="logo-mark">B</span><span class="logo-text">The <em>Beauty</em></span>@endif</a><button class="close-btn" data-close aria-label="Close"><svg class="icon"><use href="#i-x"/></svg></button></div>
  <div class="drawer-body">
    <ul class="mnav">
      @foreach($menuCategories as $cat)
        <li>
          <div><a href="{{ $cat->url }}">{{ $cat->name }}</a>@if($cat->children->count())<button data-sub aria-label="Expand {{ $cat->name }}"><svg class="icon"><use href="#i-chev"/></svg></button>@endif</div>
          @if($cat->children->count())<ul>@foreach($cat->children as $child)<li><a href="{{ $child->url }}">{{ $child->name }}</a></li>@endforeach</ul>@endif
        </li>
      @endforeach
      <li><div><a href="{{ route('brands') }}">Brands</a></div></li>
      <li><div><a href="{{ route('new') }}">What's New</a></div></li>
      <li><div><a href="{{ route('sale') }}" style="color:var(--rose)">On Sale ✦</a></div></li>
      <li><div><a href="{{ route('blog') }}">Beauty Blog</a></div></li>
      <li><div><a href="{{ auth()->check() ? route('account.index') : route('login') }}">{{ auth()->check() ? 'My Account' : 'Login / Register' }}</a></div></li>
    </ul>
  </div>
</aside>

{{-- Cart drawer --}}
<aside class="drawer drawer-right" id="cartDrawer" aria-label="Shopping bag">
  <div class="drawer-head"><h3>Your Bag</h3><button class="close-btn" data-close aria-label="Close"><svg class="icon"><use href="#i-x"/></svg></button></div>
  <div class="drawer-body" id="cartDrawerBody"><div class="muted center" style="padding:40px 0">Loading…</div></div>
  <div class="drawer-foot" id="cartDrawerFoot" @if(!$cartCount) hidden @endif>
    <div class="totals" style="margin-bottom:14px"><div><span>Subtotal</span><b data-cart-subtotal>{{ money(cart()->subtotal()) }}</b></div></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <a href="{{ route('cart') }}" class="btn btn-outline">View bag</a>
      <a href="{{ route('checkout') }}" class="btn btn-rose">Checkout</a>
    </div>
  </div>
</aside>
<div class="drawer-overlay"></div>

{{-- Quick view --}}
<div class="modal" id="quickView" role="dialog" aria-modal="true" aria-label="Quick view">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-box"><button class="close-btn" data-modal-close aria-label="Close"><svg class="icon"><use href="#i-x"/></svg></button><div class="modal-content"></div></div>
</div>

<div class="toasts" aria-live="polite"></div>
@if(session('success'))<span data-flash="{{ session('success') }}" data-type="success" hidden></span>@endif
@if(session('error'))<span data-flash="{{ session('error') }}" data-type="error" hidden></span>@endif

<nav class="bottom-nav" aria-label="Mobile">
  <a href="{{ url('/') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><svg class="icon"><use href="#i-home"/></svg><span>Home</span></a>
  <button type="button" data-open="#menuDrawer" class="{{ request()->routeIs('shop', 'category.show', 'brand*', 'sale', 'new') ? 'active' : '' }}"><svg class="icon"><use href="#i-grid"/></svg><span>Categories</span></button>
  <a href="{{ route('wishlist') }}" class="{{ request()->routeIs('wishlist') ? 'active' : '' }}"><svg class="icon"><use href="#i-heart"/></svg><span>Wishlist</span><b class="badge" data-wish-count @if(!$wishCount) hidden @endif>{{ $wishCount }}</b></a>
  <a href="{{ route('cart') }}" data-open="#cartDrawer" class="{{ request()->routeIs('cart*', 'checkout*') ? 'active' : '' }}"><svg class="icon"><use href="#i-bag"/></svg><span>Bag</span><b class="badge" data-cart-count @if(!$cartCount) hidden @endif>{{ $cartCount }}</b></a>
  <a href="{{ auth()->check() ? route('account.index') : route('login') }}" class="{{ request()->routeIs('account*', 'login', 'register') ? 'active' : '' }}"><svg class="icon"><use href="#i-user"/></svg><span>Account</span></a>
</nav>

<button class="to-top" aria-label="Back to top"><svg class="icon"><use href="#i-up"/></svg></button>
@if(setting('contact_whatsapp'))
<a class="whatsapp" href="https://wa.me/{{ preg_replace('/\D/', '', setting('contact_whatsapp')) }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg><use href="#b-whatsapp"/></svg></a>
@endif

<script>
window.ROUTES = {
  suggest: @json(route('search.suggest')), cartAdd: @json(route('cart.add')), cartUpdate: @json(route('cart.update')),
  cartRemove: @json(route('cart.remove')), cartDrawer: @json(route('cart.drawer')), wishlist: @json(route('wishlist.toggle')),
  placeholder: @json(asset('assets/img/placeholder.svg'))
};
</script>
<script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
