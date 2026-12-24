@php $items = $cart->items(); @endphp
@if($items->isEmpty())
  <div class="empty" style="border:0;background:none;padding:50px 10px">
    <div class="ic"><svg class="icon" width="36" height="36"><use href="#i-bag"/></svg></div>
    <h3>Your bag is empty</h3>
    <p class="muted">Let's find something that makes you glow.</p>
    <a href="{{ route('shop') }}" class="btn btn-rose">Start shopping</a>
  </div>
@else
  @php $remain = $cart->freeShippingRemaining(); $threshold = (float) setting('free_shipping_threshold', 0); @endphp
  @if($threshold > 0)
    <div class="ship-meter">
      @if($remain > 0) Spend <b>{{ money($remain) }}</b> more for <b>FREE delivery</b> 🚚 @else 🎉 You've unlocked <b>FREE delivery!</b> @endif
      <div class="bar"><i style="width: {{ min(100, $cart->subtotal() / $threshold * 100) }}%"></i></div>
    </div>
  @endif
  @foreach($items as $line)
    <div class="line" data-key="{{ $line->key }}">
      <a href="{{ $line->product->url }}"><img src="{{ $line->image }}" alt="{{ $line->name }}" loading="lazy"></a>
      <div>
        <a href="{{ $line->product->url }}" class="nm">{{ $line->name }}</a>
        @if($line->options)<span class="op">{{ $line->options }}</span>@endif
        <div class="ctrl">
          <div class="qty sm"><button type="button" data-cart-qty="-1" aria-label="Decrease">−</button><input type="number" value="{{ $line->qty }}" readonly aria-label="Quantity"><button type="button" data-cart-qty="1" aria-label="Increase">+</button></div>
        </div>
        <a href="#" class="rm" data-cart-remove>Remove</a>
      </div>
      <span class="pr">{{ money($line->total) }}</span>
    </div>
  @endforeach
@endif
