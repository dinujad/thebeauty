@extends('admin.layout')
@section('title', 'Orders')

@section('content')
<div class="page-head"><h1>Orders</h1></div>
<div class="tabs-inline">
  <a href="{{ route('admin.orders.index') }}" class="{{ ! request('status') ? 'active' : '' }}">All ({{ $counts->sum() }})</a>
  @foreach(\App\Models\Order::STATUSES as $k => $l)
    @if($counts[$k] ?? 0)<a href="{{ route('admin.orders.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }} ({{ $counts[$k] }})</a>@endif
  @endforeach
</div>
<div class="card">
  <form class="filters-bar" method="get"><input class="input" name="s" value="{{ request('s') }}" placeholder="Order #, name, email or phone" style="min-width:260px"><button class="btn btn-light">Search</button></form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Payment</th><th>Items</th><th>Total</th></tr></thead>
    <tbody>
      @forelse($orders as $o)
        <tr>
          <td><a href="{{ route('admin.orders.show', $o) }}" class="link">#{{ $o->number }}</a></td>
          <td>{{ $o->customer_name }}<div class="link-muted" style="font-size:.8rem">{{ $o->phone }} · {{ $o->city }}</div></td>
          <td class="link-muted">{{ $o->created_at->format('M d, Y H:i') }}</td>
          <td>@include('admin.partials.status', ['s' => $o->status])</td>
          <td>{{ $o->payment_label }}<br><span class="pill {{ $o->payment_status === 'paid' ? 'green' : '' }}">{{ ucfirst($o->payment_status) }}</span></td>
          <td>{{ $o->items_count }}</td>
          <td><b>{{ money($o->total) }}</b></td>
        </tr>
      @empty<tr><td colspan="7" class="link-muted" style="text-align:center;padding:40px">No orders found.</td></tr>@endforelse
    </tbody>
  </table></div>
  {{ $orders->links() }}
</div>
@endsection
