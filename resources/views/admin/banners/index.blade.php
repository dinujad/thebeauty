@extends('admin.layout')
@section('title', 'Banners')

@section('content')
<div class="page-head"><h1>Banners & sliders</h1><a href="{{ route('admin.banners.create') }}" class="btn btn-rose">+ Add banner</a></div>
<p class="link-muted">“Hero” banners rotate in the homepage slider. “Promo” banners show as the 3 tiles under This Week's Offers. Wrap a word in *asterisks* in the title to highlight it.</p>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th></th><th>Title</th><th>Position</th><th>Order</th><th>Status</th><th></th></tr></thead>
  <tbody>
    @forelse($banners as $b)
      <tr>
        <td><img src="{{ media($b->image) }}" alt="" style="width:140px;height:56px;object-fit:cover;border-radius:8px"></td>
        <td><a href="{{ route('admin.banners.edit', $b) }}" style="font-weight:500">{{ $b->title ?: '(no title)' }}</a><div class="link-muted" style="font-size:.8rem">{{ $b->link }}</div></td>
        <td><span class="pill {{ $b->position === 'hero' ? 'purple' : ($b->position === 'strip' ? 'gold' : 'rose') }}">{{ ucfirst($b->position) }}</span></td>
        <td>{{ $b->sort_order }}</td>
        <td><span class="pill {{ $b->is_active ? 'green' : '' }}">{{ $b->is_active ? 'Active' : 'Hidden' }}</span></td>
        <td><div class="actions"><a href="{{ route('admin.banners.edit', $b) }}" class="link">Edit</a>
          <form method="post" action="{{ route('admin.banners.destroy', $b) }}" data-confirm="Delete banner?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No banners yet.</td></tr>@endforelse
  </tbody>
</table></div></div>
@endsection
