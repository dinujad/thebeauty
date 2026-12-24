@extends('admin.layout')
@section('title', 'Products')

@section('content')
<div class="page-head"><h1>Products</h1><a href="{{ route('admin.products.create') }}" class="btn btn-rose">+ Add new product</a></div>

<div class="tabs-inline">
  <a href="{{ route('admin.products.index') }}" class="{{ ! request('status') ? 'active' : '' }}">All ({{ $counts->sum() }})</a>
  @foreach(['published' => 'Published', 'draft' => 'Drafts', 'pending' => 'Pending'] as $k => $l)
    <a href="{{ route('admin.products.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('admin.products.index', ['seo' => 'poor']) }}" class="{{ request('seo') === 'poor' ? 'active' : '' }}">🔴 Poor SEO</a>
  <a href="{{ route('admin.products.index', ['stock' => 'outofstock']) }}" class="{{ request('stock') === 'outofstock' ? 'active' : '' }}">Out of stock</a>
</div>

<div class="card">
  <form class="filters-bar" method="get">
    <input class="input" name="s" value="{{ request('s') }}" placeholder="Search name or SKU…" style="min-width:220px">
    <select class="input" name="category"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ str_repeat('— ', $c->depth) }}{{ $c->name }}</option>@endforeach</select>
    <select class="input" name="brand"><option value="">All brands</option>@foreach($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach</select>
    <select class="input" name="sort">@foreach(['latest' => 'Newest', 'name' => 'Name', 'price' => 'Price', 'stock' => 'Stock', 'sales' => 'Sales', 'seo' => 'SEO score (low first)'] as $k => $l)<option value="{{ $k }}" @selected(request('sort') === $k)>Sort: {{ $l }}</option>@endforeach</select>
    <button class="btn btn-light">Filter</button>
  </form>

  <form method="post" action="{{ route('admin.products.bulk') }}" data-confirm="Apply this bulk action to the selected products?">
    @csrf
    <div class="filters-bar" style="border-bottom:0;padding-bottom:0">
      <select class="input" name="action"><option value="">Bulk actions</option><option value="publish">Publish</option><option value="draft">Move to draft</option><option value="feature">Mark featured</option><option value="unfeature">Unmark featured</option><option value="instock">Set in stock</option><option value="outofstock">Set out of stock</option><option value="delete">Delete</option></select>
      <button class="btn btn-light btn-sm">Apply</button>
    </div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th style="width:30px"><input type="checkbox" data-check-all></th><th></th><th>Name</th><th>SKU</th><th>Stock</th><th>Price</th><th>Categories</th><th>SEO</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($products as $p)
          <tr>
            <td><input type="checkbox" name="ids[]" value="{{ $p->id }}" data-row-check></td>
            <td><img src="{{ $p->image_url }}" class="thumb" alt=""></td>
            <td>
              <a href="{{ route('admin.products.edit', $p) }}" style="font-weight:500">{{ $p->name }}</a> @if($p->is_featured)<span title="Featured">★</span>@endif
              <div class="link-muted" style="font-size:.8rem">{{ $p->brand?->name }} · {{ $p->type === 'variable' ? $p->variations->count().' variations' : 'Simple' }}</div>
              <div class="actions"><a href="{{ route('admin.products.edit', $p) }}" class="link">Edit</a><a href="{{ $p->url }}" target="_blank">View</a></div>
            </td>
            <td class="link-muted">{{ $p->sku ?: '—' }}</td>
            <td>@if($p->stock_status === 'outofstock')<span class="pill red">Out of stock</span>@elseif($p->manage_stock && $p->type === 'simple')<span class="pill {{ $p->isLowStock() ? 'orange' : 'green' }}">In stock ({{ $p->stock_quantity }})</span>@else<span class="pill green">In stock</span>@endif</td>
            <td>@if($p->compare_price)<del class="link-muted">{{ money($p->compare_price) }}</del><br>@endif<b>{{ money($p->price) }}</b></td>
            <td class="link-muted" style="font-size:.85rem">{{ $p->categories->pluck('name')->implode(', ') ?: '—' }}</td>
            <td><div class="score-ring sm" style="--v: {{ $p->seo_score }}; --c: {{ $p->seo_score >= 80 ? 'var(--good)' : ($p->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $p->seo_score }}</span></div></td>
            <td><span class="pill {{ $p->status === 'published' ? 'green' : 'orange' }}">{{ ucfirst($p->status) }}</span></td>
          </tr>
        @empty
          <tr><td colspan="9" style="text-align:center;padding:40px" class="link-muted">No products found. <a href="{{ route('admin.products.create') }}" class="link">Add your first product</a></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </form>
  {{ $products->links() }}
</div>
@endsection
