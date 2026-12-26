@extends('layouts.app')

@section('content')
<div class="container" style="max-width:820px">
  <div class="success-hero">
    <div class="check-anim"><svg class="icon" viewBox="0 0 24 24" style="stroke-width:2.4"><path d="m5 12 5 5 9-10"/></svg></div>
    <span class="eyebrow">Order confirmed</span>
    <h1>Thank you, {{ $order->first_name }}! 💖</h1>
    <p class="muted">Your order <b>#{{ $order->number }}</b> has been received. We'll send updates to <b>{{ $order->email }}</b>.</p>
  </div>
  <div class="panel">
    <div class="row-2" style="margin-bottom:10px">
      <div><small class="muted">Payment method</small><div><b>{{ $order->payment_label }}</b></div></div>
      <div><small class="muted">Deliver to</small><div>{{ $order->address }}, {{ $order->city }}</div></div>
    </div>
    @if($order->payment_method === 'koko')
      @if($order->payment_status === 'paid')
        <div class="alert alert-success">Paid with Koko: 3 interest-free instalments.@if($order->transaction_id) Transaction <b>{{ $order->transaction_id }}</b>@endif</div>
      @else
        <div class="alert alert-error koko-retry">Your Koko payment is not completed yet. We'll hold your order for a while.
          <a href="{{ route('koko.pay', $order->number) }}" class="btn btn-primary btn-sm">Pay with <img src="{{ asset('assets/img/payments/koko.png') }}" alt="Koko" width="54" height="17"></a></div>
      @endif
    @endif
    @if($order->payment_method === 'mintpay')
      @if($order->payment_status === 'paid')
        <div class="alert alert-success">Paid with Mintpay: 3 interest-free instalments.@if($order->transaction_id) Transaction <b>{{ $order->transaction_id }}</b>@endif</div>
      @else
        <div class="alert alert-error koko-retry">Your Mintpay payment is not completed yet. We'll hold your order for a while.
          <a href="{{ route('mintpay.pay', $order->number) }}" class="btn btn-primary btn-sm">Pay with <img src="{{ asset('assets/img/payments/mintpay.png') }}" alt="Mintpay" width="61" height="15"></a></div>
      @endif
    @endif
    @if($order->payment_method === 'bank' && setting('bank_details'))<div class="alert" style="background:var(--gold-soft);white-space:pre-line">{{ setting('bank_details') }}</div>@endif
    @foreach($order->items as $item)
      <div class="mini-line"><span class="im"><img src="{{ $item->image ?: media(null) }}" alt=""><span class="q">{{ $item->quantity }}</span></span><span class="nm">{{ $item->name }}@if($item->options)<br><small class="muted">{{ $item->options }}</small>@endif</span><b>{{ money($item->total) }}</b></div>
    @endforeach
    <div class="totals" style="margin-top:14px">
      <div><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
      @if($order->discount > 0)<div><span>Discount ({{ $order->coupon_code }})</span><span>− {{ money($order->discount) }}</span></div>@endif
      <div><span>Delivery</span><span>{{ $order->shipping > 0 ? money($order->shipping) : 'Free' }}</span></div>
      <div class="grand"><span>Total</span><span>{{ money($order->total) }}</span></div>
    </div>
  </div>
  <div class="center"><a href="{{ route('shop') }}" class="btn btn-rose">Continue shopping</a></div>
</div>
@endsection
