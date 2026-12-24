@extends('admin.layout')
@section('title', 'Reviews')

@section('content')
<div class="page-head"><h1>Product reviews</h1></div>
<div class="tabs-inline">
  <a href="{{ route('admin.reviews.index') }}" class="{{ ! request('status') ? 'active' : '' }}">All</a>
  <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="{{ request('status') === 'pending' ? 'active' : '' }}">Pending</a>
  <a href="{{ route('admin.reviews.index', ['status' => 'approved']) }}" class="{{ request('status') === 'approved' ? 'active' : '' }}">Approved</a>
</div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Author</th><th>Rating</th><th>Review</th><th>Product</th><th>Date</th><th></th></tr></thead>
  <tbody>
    @forelse($reviews as $r)
      <tr>
        <td><b>{{ $r->name }}</b><div class="link-muted" style="font-size:.8rem">{{ $r->email }}</div></td>
        <td style="color:#e3a13a;white-space:nowrap">{{ str_repeat('★', $r->rating) }}<span style="color:#ddd">{{ str_repeat('★', 5 - $r->rating) }}</span></td>
        <td style="max-width:420px">@if($r->title)<b>{{ $r->title }}</b><br>@endif{{ Str::limit($r->body, 160) }}</td>
        <td>@if($r->product)<a href="{{ $r->product->url }}" target="_blank" class="link">{{ Str::limit($r->product->name, 30) }}</a>@endif</td>
        <td class="link-muted">{{ $r->created_at->format('M d, Y') }}</td>
        <td><div style="display:flex;gap:6px">
          <form method="post" action="{{ route('admin.reviews.update', $r) }}">@csrf @method('PUT')<input type="hidden" name="is_approved" value="{{ $r->is_approved ? 0 : 1 }}"><button class="btn btn-xs {{ $r->is_approved ? 'btn-light' : 'btn-rose' }}">{{ $r->is_approved ? 'Unapprove' : 'Approve' }}</button></form>
          <form method="post" action="{{ route('admin.reviews.destroy', $r) }}" data-confirm="Delete review?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Delete</button></form>
        </div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No reviews.</td></tr>@endforelse
  </tbody>
</table></div>{{ $reviews->links() }}</div>
@endsection
