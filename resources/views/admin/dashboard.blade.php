@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
<div class="page-head"><h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }} ✨</h1><a href="{{ route('admin.products.create') }}" class="btn btn-rose">+ Add product</a></div>

<div class="stats">
  <div class="stat"><small>Total revenue</small><b>{{ money($stats['revenue']) }}</b></div>
  <div class="stat"><small>This month</small><b>{{ money($stats['month']) }}</b></div>
  <div class="stat"><small>Orders</small><b>{{ $stats['orders'] }}</b><a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="link-muted">{{ $stats['pending'] }} need attention →</a></div>
  <div class="stat"><small>Avg. product SEO score</small><b style="color: {{ $stats['avgSeo'] >= 80 ? 'var(--good)' : ($stats['avgSeo'] >= 50 ? 'var(--ok)' : 'var(--bad)') }}">{{ $stats['avgSeo'] }}/100</b><a href="{{ route('admin.seo.index') }}" class="link-muted">{{ $poorSeo }} products need work →</a></div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px" class="dash-grid">
  <div class="card">
    <div class="card-h"><h3>Sales — last 14 days</h3></div>
    <div class="card-b">
      @php $max = max(1, $chart->max('total')); @endphp
      <div class="chart">
        @foreach($chart as $d)<div class="col"><div class="bar" style="height: {{ $d['total'] / $max * 100 }}%" data-v="{{ money($d['total']) }}"></div><small>{{ $d['day'] }}</small></div>@endforeach
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Top sellers</h3></div>
    <div class="card-b" style="padding:6px 18px">
      @forelse($topProducts as $p)
        <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)"><img src="{{ $p->image_url }}" class="thumb" style="width:40px;height:40px;border-radius:8px;object-fit:cover" alt=""><a href="{{ route('admin.products.edit', $p) }}" style="flex:1;font-size:.9rem">{{ Str::limit($p->name, 38) }}</a><b>{{ $p->total_sales }}</b></div>
      @empty<p class="link-muted">No sales yet.</p>@endforelse
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px" class="dash-grid">
  <div class="card">
    <div class="card-h"><h3>Recent orders</h3><a href="{{ route('admin.orders.index') }}" class="link">View all</a></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th></tr></thead>
      <tbody>
        @forelse($recentOrders as $o)
          <tr><td><a href="{{ route('admin.orders.show', $o) }}" class="link">#{{ $o->number }}</a></td><td>{{ $o->customer_name }}</td><td>@include('admin.partials.status', ['s' => $o->status])</td><td>{{ money($o->total) }}</td><td class="link-muted">{{ $o->created_at->diffForHumans() }}</td></tr>
        @empty<tr><td colspan="5" class="link-muted">No orders yet.</td></tr>@endforelse
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Low stock</h3></div>
    <div class="card-b" style="padding:6px 18px">
      @forelse($lowStock as $p)
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)"><a href="{{ route('admin.products.edit', $p) }}" style="font-size:.9rem">{{ Str::limit($p->name, 34) }}</a><span class="pill {{ $p->stock_quantity <= 0 ? 'red' : 'orange' }}">{{ $p->stock_quantity }}</span></div>
      @empty<p class="link-muted">All products are well stocked 🎉</p>@endforelse
      @if($pendingReviews)<p style="margin-top:14px"><a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="link">{{ $pendingReviews }} review(s) awaiting approval →</a></p>@endif
    </div>
  </div>
</div>
@push('head')<style>@media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr !important; } }</style>@endpush
@endsection
