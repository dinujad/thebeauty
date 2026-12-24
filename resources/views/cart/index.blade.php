@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><div class="container"><h1>Your Shopping Bag</h1><p class="intro">{{ $cart->count() }} {{ Str::plural('item', $cart->count()) }} in your bag</p></div></section>

<div class="container">
@if($cart->count() === 0)
  <div class="empty" style="margin-top:40px">
    <div class="ic"><svg class="icon" width="36" height="36"><use href="#i-bag"/></svg></div>
    <h2>Your bag is empty</h2>
    <p class="muted">Looks like you haven't added anything yet.</p>
    <a href="{{ route('shop') }}" class="btn btn-rose">Continue shopping</a>
  </div>
@else
  <div class="cart-page">
    <div>
      <div class="cart-table">
        @foreach($cart->items() as $line)
          <div class="line" data-key="{{ $line->key }}">
            <a href="{{ $line->product->url }}"><img src="{{ $line->image }}" alt="{{ $line->name }}"></a>
            <div>
              @if($line->product->brand)<small class="card-brand">{{ $line->product->brand->name }}</small>@endif
              <a href="{{ $line->product->url }}" class="nm">{{ $line->name }}</a>
              @if($line->options)<span class="op">{{ $line->options }}</span><br>@endif
              <span class="muted" style="font-size:.88rem">{{ money($line->price) }} each</span><br>
              <a href="#" class="rm" data-cart-remove>Remove</a>
            </div>
            <div class="qty sm"><button type="button" data-cart-qty="-1" aria-label="Decrease">−</button><input type="number" value="{{ $line->qty }}" readonly aria-label="Quantity"><button type="button" data-cart-qty="1" aria-label="Increase">+</button></div>
            <span class="pr">{{ money($line->total) }}</span>
          </div>
        @endforeach
      </div>
      <a href="{{ route('shop') }}" class="link-arrow" style="margin-top:18px"><svg class="icon" width="16" style="transform:rotate(180deg)"><use href="#i-arrow"/></svg> Continue shopping</a>
    </div>

    <aside class="summary-card">
      <h3>Order summary</h3>
      @include('partials.cart-summary', ['cart' => $cart, 'withCoupon' => true])
      <a href="{{ route('checkout') }}" class="btn btn-rose btn-block" style="margin-top:20px">Proceed to checkout <svg class="icon" width="18"><use href="#i-arrow"/></svg></a>
      <div class="muted center" style="font-size:.82rem;margin-top:12px">🔒 Secure checkout · Cash on delivery available</div>
    </aside>
  </div>
@endif
</div>

@if($crossSells->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Pairs perfectly', 'title' => 'Complete your <em>routine</em>'])
  <div class="grid">@foreach($crossSells as $p)@include('partials.product-card', ['p' => $p])@endforeach</div>
</section>
@endif
@endsection
