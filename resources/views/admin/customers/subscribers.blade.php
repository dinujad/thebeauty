@extends('admin.layout')
@section('title', 'Subscribers')

@section('content')
<div class="page-head"><h1>Newsletter subscribers</h1><a href="{{ route('admin.subscribers.export') }}" class="btn btn-light">⬇ Export CSV</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Email</th><th>Subscribed</th></tr></thead>
  <tbody>
    @forelse($subscribers as $s)<tr><td>{{ $s->email }}</td><td class="link-muted">{{ $s->created_at->format('M d, Y H:i') }}</td></tr>
    @empty<tr><td colspan="2" class="link-muted">No subscribers yet.</td></tr>@endforelse
  </tbody>
</table></div>{{ $subscribers->links() }}</div>
@endsection
