@extends('layouts.app')

@section('content')
<section class="page-hero"><div class="container"><a href="{{ route('account.index') }}" class="link-arrow">← My account</a><h1>Order #{{ $order->number }}</h1><p class="intro">Placed on {{ $order->created_at->format('F d, Y') }} · <span class="status {{ $order->status }}">{{ $order->status_label }}</span></p></div></section>
<div class="container" style="max-width:860px;padding-top:30px">
  <div class="panel">
    @foreach($order->items as $item)
      <div class="mini-line"><span class="im"><img src="{{ $item->image ?: media(null) }}" alt=""><span class="q">{{ $item->quantity }}</span></span><span class="nm">{{ $item->name }}@if($item->options)<br><small class="muted">{{ $item->options }}</small>@endif</span><b>{{ money($item->total) }}</b></div>
    @endforeach
    <div class="totals" style="margin-top:14px">
      <div><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
      @if($order->discount > 0)<div><span>Discount</span><span>− {{ money($order->discount) }}</span></div>@endif
      <div><span>Delivery</span><span>{{ $order->shipping > 0 ? money($order->shipping) : 'Free' }}</span></div>
      <div class="grand"><span>Total</span><span>{{ money($order->total) }}</span></div>
    </div>
  </div>
  <div class="panel"><h3>Delivery</h3><p class="muted" style="margin:0">{{ $order->customer_name }}<br>{{ $order->address }}, {{ $order->city }} {{ $order->postcode }}<br>{{ $order->phone }}</p></div>
</div>
@endsection
