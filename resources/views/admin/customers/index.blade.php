@extends('admin.layout')
@section('title', 'Customers')

@section('content')
<div class="page-head"><h1>Customers</h1></div>
<div class="card">
  <form class="filters-bar" method="get"><input class="input" name="s" value="{{ request('s') }}" placeholder="Name, email or phone" style="min-width:260px"><button class="btn btn-light">Search</button></form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Orders</th><th>Total spent</th><th>Joined</th></tr></thead>
    <tbody>
      @forelse($customers as $c)
        <tr><td><b>{{ $c->name }}</b></td><td>{{ $c->email }}</td><td>{{ $c->phone }}</td><td>{{ $c->city }}</td><td>{{ $c->orders_count }}</td><td>{{ money($c->orders_sum_total ?? 0) }}</td><td class="link-muted">{{ $c->created_at->format('M d, Y') }}</td></tr>
      @empty<tr><td colspan="7" class="link-muted">No customers yet.</td></tr>@endforelse
    </tbody>
  </table></div>{{ $customers->links() }}
</div>
@endsection
