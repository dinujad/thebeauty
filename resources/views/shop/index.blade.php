@extends('layouts.app')

@section('content')
<section class="page-hero">
  <span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="container">
    @include('partials.crumbs')
    <h1>{{ $heading }}</h1>
    @if(! empty($intro))<div class="intro">{!! nl2br(e(strip_tags($intro))) !!}</div>@endif
    @if(isset($category) && $category->children->count())
      <div class="subcats">@foreach($category->children as $child)<a href="{{ $child->url }}">{{ $child->name }}</a>@endforeach</div>
    @endif
  </div>
</section>

@php
  $req = request();
  $active = collect();
  foreach ((array) $req->input('brand') as $v) $active->push(['brand', $v, $filterBrands->firstWhere('slug', $v)?->name ?? $v]);
  foreach ((array) $req->input('cat') as $v) $active->push(['cat', $v, $v]);
  foreach ((array) $req->input('skin') as $v) $active->push(['skin', $v, $v]);
  foreach ((array) $req->input('concern') as $v) $active->push(['concern', $v, $v]);
  if ($req->boolean('sale')) $active->push(['sale', '1', 'On sale']);
  if ($req->boolean('instock')) $active->push(['instock', '1', 'In stock']);
  if ($req->filled('min') || $req->filled('max')) $active->push(['price', '', 'Price: '.($req->min ?: 0).' – '.($req->max ?: '∞')]);
  $removeUrl = function ($key, $val) use ($req) {
      $q = $req->except('page');
      if ($key === 'price') { unset($q['min'], $q['max']); }
      elseif (is_array($q[$key] ?? null)) { $q[$key] = array_values(array_diff($q[$key], [$val])); }
      else unset($q[$key]);
      return url()->current().($q ? '?'.http_build_query($q) : '');
  };
@endphp

<div class="container shop">
  <aside class="filters" aria-label="Filters">
    <form id="filterForm" method="get">
      @if(! empty($searchTerm))<input type="hidden" name="q" value="{{ $searchTerm }}">@endif
      @if($req->filled('sort'))<input type="hidden" name="sort" value="{{ $req->sort }}">@endif
      <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px">
        <h3 style="margin:0;font-size:1.3rem">Filter by</h3>
        <button type="button" class="close-btn filter-toggle" data-close aria-label="Close filters" style="display:none"><svg class="icon"><use href="#i-x"/></svg></button>
      </div>

      @if(! isset($category))
      <details class="fblock" open>
        <summary>Category <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          @foreach($filterCategories as $c)
            <label class="check"><input type="checkbox" name="cat[]" value="{{ $c->slug }}" @checked(in_array($c->slug, (array) $req->cat))> {{ $c->name }}</label>
          @endforeach
        </div>
      </details>
      @endif

      @if(! isset($brand) && $filterBrands->count())
      <details class="fblock" open>
        <summary>Brand <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          @foreach($filterBrands as $b)
            <label class="check"><input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked(in_array($b->slug, (array) $req->brand))> {{ $b->name }} <span class="count">{{ $b->products_count }}</span></label>
          @endforeach
        </div>
      </details>
      @endif

      <details class="fblock" open>
        <summary>Price (Rs) <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts" style="overflow:visible">
          <div class="price-inputs"><input class="input" type="number" name="min" min="0" placeholder="Min" value="{{ $req->min }}"><span>–</span><input class="input" type="number" name="max" min="0" placeholder="Max" value="{{ $req->max }}"></div>
          <button class="btn btn-sm btn-outline" type="submit">Apply</button>
        </div>
      </details>

      <details class="fblock" @if($req->skin) open @endif>
        <summary>Skin type <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          @foreach(\App\Models\Product::SKIN_TYPES as $s)
            <label class="check"><input type="checkbox" name="skin[]" value="{{ $s }}" @checked(in_array($s, (array) $req->skin))> {{ $s }}</label>
          @endforeach
        </div>
      </details>

      <details class="fblock" @if($req->concern) open @endif>
        <summary>Skin concern <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          @foreach(\App\Models\Product::CONCERNS as $s)
            <label class="check"><input type="checkbox" name="concern[]" value="{{ $s }}" @checked(in_array($s, (array) $req->concern))> {{ $s }}</label>
          @endforeach
        </div>
      </details>

      <details class="fblock" open>
        <summary>Availability <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          <label class="check"><input type="checkbox" name="sale" value="1" @checked($req->boolean('sale'))> On sale</label>
          <label class="check"><input type="checkbox" name="instock" value="1" @checked($req->boolean('instock'))> In stock only</label>
        </div>
      </details>

      <details class="fblock">
        <summary>Rating <svg class="icon"><use href="#i-chev"/></svg></summary>
        <div class="opts">
          @foreach([4, 3] as $r)
            <label class="check"><input type="radio" name="rating" value="{{ $r }}" @checked($req->rating == $r)> @include('partials.stars', ['rating' => $r]) & up</label>
          @endforeach
        </div>
      </details>
    </form>
  </aside>

  <div>
    <div class="toolbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button class="btn btn-sm btn-outline filter-toggle" type="button"><svg class="icon" width="16"><use href="#i-filter"/></svg> Filters</button>
        <span class="count">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</span>
      </div>
      <label style="display:flex;align-items:center;gap:10px">
        <span class="muted" style="font-size:.9rem">Sort by</span>
        <select class="input" data-sort style="width:auto;padding:10px 40px 10px 16px">
          @foreach(['default' => 'Featured', 'popular' => 'Best selling', 'newest' => 'Newest', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'rating' => 'Top rated', 'name' => 'Name A–Z'] as $k => $l)
            <option value="{{ $k }}" @selected($req->input('sort', 'default') === $k)>{{ $l }}</option>
          @endforeach
        </select>
      </label>
    </div>

    @if($active->count())
      <div class="chips">
        @foreach($active as [$k, $v, $label])<a class="chip" href="{{ $removeUrl($k, $v) }}">{{ $label }} ✕</a>@endforeach
        <a class="chip" style="background:none;text-decoration:underline" href="{{ url()->current() }}{{ ! empty($searchTerm) ? '?q='.urlencode($searchTerm) : '' }}">Clear all</a>
      </div>
    @endif

    @if($products->count())
      <div class="grid" data-stagger>
        @foreach($products as $p)@include('partials.product-card', ['p' => $p])@endforeach
      </div>
      {{ $products->links() }}
    @else
      <div class="empty">
        <div class="ic"><svg class="icon" width="36" height="36"><use href="#i-search"/></svg></div>
        <h3>No products found</h3>
        <p class="muted">Try removing some filters or searching for something else.</p>
        <a href="{{ route('shop') }}" class="btn btn-rose">Browse all products</a>
      </div>
    @endif

  </div>
</div>
@endsection
