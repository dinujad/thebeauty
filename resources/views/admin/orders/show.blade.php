@extends('admin.layout')
@section('title', 'Order #'.$order->number)

@section('content')
<div class="page-head"><h1>Order #{{ $order->number }} @include('admin.partials.status', ['s' => $order->status])</h1><div style="display:flex;gap:8px"><button onclick="window.print()" class="btn btn-light btn-sm">🖨 Print</button><a href="{{ route('admin.orders.index') }}" class="btn btn-light btn-sm">← All orders</a></div></div>
<div class="editor">
  <div>
    <div class="card">
      <div class="card-h"><h3>Items</h3><span class="link-muted">Placed {{ $order->created_at->format('M d, Y \a\t H:i') }}</span></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th></th><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
          @foreach($order->items as $i)
            <tr><td><img src="{{ $i->image ?: media(null) }}" class="thumb" alt=""></td><td>@if($i->product)<a href="{{ route('admin.products.edit', $i->product_id) }}" class="link">{{ $i->name }}</a>@else{{ $i->name }}@endif<div class="link-muted" style="font-size:.8rem">{{ $i->options }} {{ $i->sku ? '· SKU '.$i->sku : '' }}</div></td><td>{{ money($i->price) }}</td><td>× {{ $i->quantity }}</td><td><b>{{ money($i->total) }}</b></td></tr>
          @endforeach
        </tbody>
      </table></div>
      <div class="card-b" style="max-width:340px;margin-left:auto">
        <div style="display:flex;justify-content:space-between"><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
        @if($order->discount > 0)<div style="display:flex;justify-content:space-between;color:var(--good)"><span>Discount ({{ $order->coupon_code }})</span><span>− {{ money($order->discount) }}</span></div>@endif
        <div style="display:flex;justify-content:space-between"><span>Shipping</span><span>{{ money($order->shipping) }}</span></div>
        <div style="display:flex;justify-content:space-between;font-size:1.15rem;font-weight:600;border-top:1px solid var(--line);margin-top:8px;padding-top:8px"><span>Total</span><span>{{ money($order->total) }}</span></div>
      </div>
    </div>
    @if($order->notes)<div class="card"><div class="card-h"><h3>Customer note</h3></div><div class="card-b">{{ $order->notes }}</div></div>@endif
  </div>
  <div class="editor-side">
    <form class="card" method="post" action="{{ route('admin.orders.update', $order) }}">
      @csrf @method('PUT')
      <div class="card-h"><h3>Update order</h3></div>
      <div class="card-b">
        <div class="field"><label>Status</label><select name="status">@foreach(\App\Models\Order::STATUSES as $k => $l)<option value="{{ $k }}" @selected($order->status === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field"><label>Payment status</label><select name="payment_status">@foreach(['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $k => $l)<option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field"><label>Private note</label><textarea name="admin_note" rows="3">{{ $order->admin_note }}</textarea></div>
        <button class="btn btn-rose btn-block">Save</button>
      </div>
    </form>
    <div class="card"><div class="card-h"><h3>Customer</h3></div><div class="card-b" style="line-height:1.8">
      <b>{{ $order->customer_name }}</b><br>
      <a href="mailto:{{ $order->email }}" class="link">{{ $order->email }}</a><br>
      <a href="tel:{{ $order->phone }}" class="link">{{ $order->phone }}</a> · <a href="https://wa.me/{{ preg_replace('/^0/', '94', preg_replace('/\D/', '', $order->phone)) }}" target="_blank" class="link">WhatsApp</a><br>
      {{ $order->address }}<br>{{ $order->city }}{{ $order->district ? ', '.$order->district : '' }} {{ $order->postcode }}<br>
      <span class="link-muted">Payment: {{ $order->payment_label }}</span>@if($order->transaction_id)<br><span class="link-muted">Transaction: {{ $order->transaction_id }}</span>@endif
      @if($order->user_id)<br><span class="pill purple">Registered customer</span>@endif
    </div></div>
    <form method="post" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete this order permanently?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete order</button></form>
  </div>
</div>
@endsection
