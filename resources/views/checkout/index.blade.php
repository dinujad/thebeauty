@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><div class="container"><h1>Checkout</h1><p class="intro">Almost there — just a few details and your beauty haul is on its way.</p></div></section>

<form method="post" action="{{ route('checkout.store') }}" class="container checkout">
  @csrf
  <div>
    @if($errors->any())<div class="alert alert-error">Please check the highlighted fields.</div>@endif
    @guest<div class="alert" style="background:var(--blush-soft)">Returning customer? <a href="{{ route('login') }}" style="color:var(--rose);font-weight:500">Log in</a> for faster checkout.</div>@endguest

    <div class="panel">
      <h3><span class="n">1</span> Contact information</h3>
      <div class="row-2">
        <div class="field"><label for="email">Email *</label><input id="email" type="email" name="email" required value="{{ old('email', $user?->email) }}" autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="phone">Mobile number *</label><input id="phone" type="tel" name="phone" required value="{{ old('phone', $user?->phone) }}" placeholder="07X XXX XXXX" autocomplete="tel">@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
      </div>
    </div>

    <div class="panel">
      <h3><span class="n">2</span> Delivery address</h3>
      <div class="row-2">
        <div class="field"><label for="first_name">First name *</label><input id="first_name" name="first_name" required value="{{ old('first_name', $user ? explode(' ', $user->name)[0] : '') }}" autocomplete="given-name">@error('first_name')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name', $user ? trim(Str::after($user->name, ' ')) : '') }}" autocomplete="family-name"></div>
      </div>
      <div class="field"><label for="address">Street address *</label><input id="address" name="address" required value="{{ old('address', $user?->address) }}" placeholder="House number and street name" autocomplete="street-address">@error('address')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="row-2">
        <div class="field"><label for="city">Town / City *</label><input id="city" name="city" required value="{{ old('city', $user?->city) }}" autocomplete="address-level2">@error('city')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="district">District</label>
          <select id="district" name="district" class="input">@foreach($districts as $d)<option @selected(old('district', 'Colombo') === $d)>{{ $d }}</option>@endforeach</select></div>
      </div>
      <div class="row-2">
        <div class="field"><label for="postcode">Postcode</label><input id="postcode" name="postcode" value="{{ old('postcode', $user?->postcode) }}" autocomplete="postal-code"></div>
        <div></div>
      </div>
      <div class="field"><label for="notes">Order notes (optional)</label><textarea id="notes" name="notes" rows="3" placeholder="Notes about your order, e.g. special delivery instructions">{{ old('notes') }}</textarea></div>
      @if(setting('delivery_note'))<p class="muted" style="font-size:.88rem;margin:0">🚚 {{ setting('delivery_note') }}</p>@endif
    </div>

    <div class="panel">
      <h3><span class="n">3</span> Payment</h3>
      @foreach($methods as $key => $label)
        <label class="pay-opt">
          <span class="hd"><input type="radio" name="payment_method" value="{{ $key }}" @checked(old('payment_method', array_key_first($methods)) === $key)> {{ $label }}@if($key === 'koko')<img class="koko-logo" src="{{ asset('assets/img/payments/koko.png') }}" alt="Koko" width="60" height="19">@endif @if($key === 'mintpay')<img class="koko-logo" src="{{ asset('assets/img/payments/mintpay.png') }}" alt="Mintpay" width="77" height="19">@endif</span>
          <div class="desc">
            @if($key === 'cod')Pay with cash when your order is delivered.@endif
            @if($key === 'bank'){{ setting('bank_details', 'Make your payment directly into our bank account. Use your order number as the payment reference.') }}@endif
            @if($key === 'card')Pay securely with Visa, Mastercard or AMEX.@endif
            @if($key === 'koko')Pay in 3 interest-free instalments of <b>{{ money(\App\Support\Instalments::amount($cart->total())) }}</b> with your debit or credit card. You'll be taken to Koko to complete the payment.@endif
            @if($key === 'mintpay')Pay in 3 interest-free instalments of <b>{{ money(\App\Support\Instalments::amount($cart->total())) }}</b>. You'll be taken to Mintpay to complete the payment.@endif
          </div>
        </label>
      @endforeach
      @error('payment_method')<span class="error-text">{{ $message }}</span>@enderror
    </div>
  </div>

  <aside class="summary-card">
    <h3>Your order</h3>
    @foreach($cart->items() as $line)
      <div class="mini-line">
        <span class="im"><img src="{{ $line->image }}" alt=""><span class="q">{{ $line->qty }}</span></span>
        <span class="nm">{{ $line->name }}@if($line->options)<br><small class="muted">{{ $line->options }}</small>@endif</span>
        <b>{{ money($line->total) }}</b>
      </div>
    @endforeach
    <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
    @include('partials.cart-summary', ['cart' => $cart, 'withCoupon' => true])
    <button type="submit" class="btn btn-rose btn-block" style="margin-top:20px;height:56px">Place order · {{ money($cart->total()) }}</button>
    <p class="muted center" style="font-size:.8rem;margin-top:12px">By placing your order you agree to our terms & conditions.</p>
  </aside>
</form>
@endsection
