@php $remain = $cart->freeShippingRemaining(); $threshold = (float) setting('free_shipping_threshold', 0); $coupon = $cart->coupon(); @endphp
@if($threshold > 0)
  <div class="ship-meter">
    @if($remain > 0) Spend <b>{{ money($remain) }}</b> more for <b>FREE delivery</b> 🚚 @else 🎉 You've unlocked <b>FREE delivery!</b> @endif
    <div class="bar"><i style="width: {{ min(100, $cart->subtotal() / $threshold * 100) }}%"></i></div>
  </div>
@endif
@if(! empty($withCoupon))
  @if($coupon)
    <div class="applied"><span>🎟 <b>{{ $coupon->code }}</b> applied</span>
      <form method="post" action="{{ route('cart.coupon.remove') }}">@csrf<button style="text-decoration:underline">Remove</button></form></div>
  @else
    <form class="coupon-form" method="post" action="{{ route('cart.coupon') }}">@csrf
      <input class="input" name="code" placeholder="Coupon code" aria-label="Coupon code" required><button class="btn btn-outline btn-sm">Apply</button></form>
  @endif
@endif
<div class="totals">
  <div><span>Subtotal</span><span>{{ money($cart->subtotal()) }}</span></div>
  @if($cart->discount() > 0)<div style="color:var(--success)"><span>Discount</span><span>− {{ money($cart->discount()) }}</span></div>@endif
  <div><span>Delivery</span><span>{{ $cart->shipping() > 0 ? money($cart->shipping()) : 'Free' }}</span></div>
  <div class="grand"><span>Total</span><span>{{ money($cart->total()) }}</span></div>
</div>
