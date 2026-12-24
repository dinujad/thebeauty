<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title', 'Dashboard') · {{ setting('site_name', config('app.name')) }} Admin</title>
<link rel="icon" href="{{ asset('favicon.svg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}">
@stack('head')
</head>
<body>
@include('partials.sprite')
@php
  $pendingOrders = \App\Models\Order::whereIn('status', ['pending', 'processing'])->count();
  $pendingReviews = \App\Models\Review::where('is_approved', false)->count();
  $nav = [
    ['Store', null],
    ['Dashboard', 'admin.dashboard', 'i-sparkle', 'admin.dashboard'],
    ['Orders', 'admin.orders.index', 'i-box', 'admin.orders.*', $pendingOrders],
    ['Products', 'admin.products.index', 'i-bag', 'admin.products.index'],
    ['Add Product', 'admin.products.create', 'i-gift', 'admin.products.create'],
    ['Categories', 'admin.categories.index', 'i-menu', 'admin.categories.*'],
    ['Brands', 'admin.brands.index', 'i-shield', 'admin.brands.*'],
    ['Reviews', 'admin.reviews.index', 's-star', 'admin.reviews.*', $pendingReviews],
    ['Coupons', 'admin.coupons.index', 'i-cash', 'admin.coupons.*'],
    ['Customers', 'admin.customers.index', 'i-user', 'admin.customers.*'],
    ['Content', null],
    ['Banners & Sliders', 'admin.banners.index', 'i-eye', 'admin.banners.*'],
    ['Pages', 'admin.pages.index', 'i-leaf', 'admin.pages.*'],
    ['Blog Posts', 'admin.posts.index', 'i-mail', 'admin.posts.*'],
    ['Testimonials', 'admin.testimonials.index', 'i-heart', 'admin.testimonials.*'],
    ['Subscribers', 'admin.subscribers.index', 'i-mail', 'admin.subscribers.*'],
    ['SEO', null],
    ['SEO Audit', 'admin.seo.index', 'i-search', 'admin.seo.*'],
    ['Redirects (301)', 'admin.redirects.index', 'i-return', 'admin.redirects.*'],
    ['SEO Settings', ['admin.settings', 'seo'], 'i-filter', null],
    ['Settings', null],
    ['General', ['admin.settings', 'general'], 'i-sparkle', null],
    ['Shipping & Payments', ['admin.settings', 'shipping'], 'i-truck', null],
    ['Social Links', ['admin.settings', 'social'], 'i-heart', null],
  ];
@endphp
<div class="admin">
  <aside class="side" id="side">
    <a href="{{ route('admin.dashboard') }}" class="brand"><span>B</span><span>{{ setting('site_name', 'The Beauty') }}</span></a>
    @foreach($nav as $item)
      @if($item[1] === null)
        <small>{{ $item[0] }}</small>
      @else
        @php
          $url = is_array($item[1]) ? route($item[1][0], $item[1][1]) : route($item[1]);
          $active = $item[3] ? request()->routeIs($item[3]) : url()->current() === $url;
        @endphp
        <a href="{{ $url }}" class="{{ $active ? 'active' : '' }}"><svg class="icon"><use href="#{{ $item[2] }}"/></svg>{{ $item[0] }}@if(! empty($item[4]))<span class="count">{{ $item[4] }}</span>@endif</a>
      @endif
    @endforeach
  </aside>
  <div class="main">
    <header class="topnav">
      <div class="left">
        <button class="burger" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu"><svg class="icon"><use href="#i-menu"/></svg></button>
        <a href="{{ url('/') }}" target="_blank" class="link-muted">↗ View store</a>
      </div>
      <div class="right">
        <span class="link-muted">{{ auth()->user()->name }}</span>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-light btn-sm">Log out</button></form>
      </div>
    </header>
    <div class="content">
      @if(session('success'))<div class="alert alert-success">✓ {{ session('success') }}</div>@endif
      @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="alert alert-error"><b>Please fix the following:</b><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @yield('content')
    </div>
  </div>
</div>
<script>window.ADMIN = { csrf: @json(csrf_token()), slug: @json(route('admin.slug')), upload: @json(route('admin.editor.upload')), productSearch: @json(route('admin.products.search')), site: @json(url('/')), siteName: @json(setting('site_name', config('app.name'))), favicon: @json(asset('favicon.svg')), titleFormat: @json(setting('seo_title_format', '%title% %sep% %sitename%')), sep: @json(setting('seo_title_separator', '|')), currency: @json(setting('currency_code', 'LKR')) };</script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<script src="{{ asset('assets/js/admin.js') }}?v={{ filemtime(public_path('assets/js/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
