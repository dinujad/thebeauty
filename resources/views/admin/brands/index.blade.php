@extends('admin.layout')
@section('title', 'Brands')

@section('content')
<div class="page-head"><h1>Brands</h1><a href="{{ route('admin.brands.create') }}" class="btn btn-rose">+ Add brand</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th></th><th>Name</th><th>Products</th><th>Featured</th><th>SEO</th><th></th></tr></thead>
  <tbody>
    @forelse($brands as $b)
      <tr>
        <td>@if($b->logo)<img src="{{ $b->logo_url }}" class="thumb" style="object-fit:contain" alt="">@else<div class="thumb" style="display:grid;place-items:center;font-weight:600">{{ mb_substr($b->name, 0, 1) }}</div>@endif</td>
        <td><a href="{{ route('admin.brands.edit', $b) }}" style="font-weight:500">{{ $b->name }}</a> @unless($b->is_active)<span class="pill">Hidden</span>@endunless</td>
        <td>{{ $b->products_count }}</td>
        <td>{!! $b->is_featured ? '★' : '—' !!}</td>
        <td><div class="score-ring sm" style="--v: {{ $b->seo_score }}; --c: {{ $b->seo_score >= 80 ? 'var(--good)' : ($b->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $b->seo_score }}</span></div></td>
        <td><div class="actions"><a href="{{ route('admin.brands.edit', $b) }}" class="link">Edit</a><a href="{{ $b->url }}" target="_blank">View</a>
          <form method="post" action="{{ route('admin.brands.destroy', $b) }}" data-confirm="Delete this brand?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No brands yet.</td></tr>@endforelse
  </tbody>
</table></div>{{ $brands->links() }}</div>
@endsection
