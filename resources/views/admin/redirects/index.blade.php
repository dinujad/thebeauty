@extends('admin.layout')
@section('title', 'Redirects')

@section('content')
<div class="page-head"><h1>Redirect manager</h1><a href="{{ route('admin.redirects.create') }}" class="btn btn-rose">+ Add redirect</a></div>
<p class="link-muted">301 redirects keep your Google rankings when URLs change. They're created automatically whenever you change a product, category, brand, page or post slug.</p>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>From</th><th>To</th><th>Type</th><th>Hits</th><th>Created</th><th></th></tr></thead>
  <tbody>
    @forelse($redirects as $r)
      <tr>
        <td><code>{{ $r->from_path }}</code></td>
        <td><code>{{ $r->to_path }}</code></td>
        <td><span class="pill {{ $r->status_code == 301 ? 'green' : 'orange' }}">{{ $r->status_code }}</span></td>
        <td>{{ $r->hits }}</td>
        <td class="link-muted">{{ $r->created_at->format('M d, Y') }}</td>
        <td><div class="actions"><a href="{{ route('admin.redirects.edit', $r) }}" class="link">Edit</a>
          <form method="post" action="{{ route('admin.redirects.destroy', $r) }}" data-confirm="Delete redirect?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No redirects yet.</td></tr>@endforelse
  </tbody>
</table></div>{{ $redirects->links() }}</div>
@endsection
