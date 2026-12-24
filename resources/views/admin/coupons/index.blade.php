@extends('admin.layout')
@section('title', 'Coupons')

@section('content')
<div class="page-head"><h1>Coupons</h1><a href="{{ route('admin.coupons.create') }}" class="btn btn-rose">+ Add coupon</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Code</th><th>Type</th><th>Amount</th><th>Min. spend</th><th>Usage</th><th>Expires</th><th>Status</th><th></th></tr></thead>
  <tbody>
    @forelse($coupons as $c)
      <tr>
        <td><a href="{{ route('admin.coupons.edit', $c) }}"><code style="background:var(--blush);padding:3px 8px;border-radius:6px;font-weight:600">{{ $c->code }}</code></a></td>
        <td>{{ ['percent' => 'Percentage', 'fixed' => 'Fixed amount', 'free_shipping' => 'Free shipping'][$c->type] }}</td>
        <td>{{ $c->type === 'percent' ? (float) $c->amount.'%' : ($c->type === 'fixed' ? money($c->amount) : '—') }}</td>
        <td>{{ $c->min_spend ? money($c->min_spend) : '—' }}</td>
        <td>{{ $c->used_count }}{{ $c->usage_limit ? ' / '.$c->usage_limit : '' }}</td>
        <td class="link-muted">{{ $c->expires_at?->format('M d, Y') ?? 'Never' }}</td>
        <td><span class="pill {{ $c->is_active && ! ($c->expires_at?->isPast()) ? 'green' : 'red' }}">{{ $c->is_active ? ($c->expires_at?->isPast() ? 'Expired' : 'Active') : 'Disabled' }}</span></td>
        <td><div class="actions"><a href="{{ route('admin.coupons.edit', $c) }}" class="link">Edit</a>
          <form method="post" action="{{ route('admin.coupons.destroy', $c) }}" data-confirm="Delete coupon?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="8" class="link-muted">No coupons yet.</td></tr>@endforelse
  </tbody>
</table></div>{{ $coupons->links() }}</div>
@endsection
