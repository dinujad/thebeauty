@php $remain = $cart->freeShippingRemaining(); $threshold = (float) setting('free_shipping_threshold', 0); $coupon = $cart->coupon(); @endphp
@if($threshold > 0)
  <div class="ship-meter">
    @if($remain > 0) Spend <b>{{ money($remain) }}</b> more for <b>FREE delivery</b> 🚚 @else 🎉 You've unlocked <b>FREE delivery!</b> @endif
    <div class="bar"><i style="width: {{ min(100, $cart->subtotal() / $threshold * 100) }}%"></i></div>
  </div>
@endif
@if(! empty($withCoupon))
  {{-- Coupon is optional. Its fields point at forms rendered outside the page (see @push below), so they
       never become part of the checkout form and can't block "Place order". --}}
  @if($coupon)
    <div class="applied"><span>🎟 <b>{{ $coupon->code }}</b> applied</span>
      <button type="submit" form="couponRemoveForm" style="text-decoration:underline">Remove</button></div>
  @else
    <div class="coupon-form">
      <input class="input" name="code" form="couponApplyForm" placeholder="Coupon code (optional)" aria-label="Coupon code (optional)" required>
      <button type="submit" form="couponApplyForm" class="btn btn-outline btn-sm">Apply</button>
    </div>
  @endif
  @once
    @push('scripts')
      <form id="couponApplyForm" method="post" action="{{ route('cart.coupon') }}" hidden>@csrf</form>
      <form id="couponRemoveForm" method="post" action="{{ route('cart.coupon.remove') }}" hidden>@csrf</form>
    @endpush
  @endonce
@endif
<div class="totals">
  <div><span>Subtotal</span><span>{{ money($cart->subtotal()) }}</span></div>
  @if($cart->discount() > 0)<div style="color:var(--success)"><span>Discount</span><span>− {{ money($cart->discount()) }}</span></div>@endif
  <div><span>Delivery</span><span>{{ $cart->shipping() > 0 ? money($cart->shipping()) : 'Free' }}</span></div>
  <div class="grand"><span>Total</span><span>{{ money($cart->total()) }}</span></div>
</div>
