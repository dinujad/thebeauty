@extends('admin.layout')
@section('title', 'Categories')

@section('content')
<div class="page-head"><h1>Product categories</h1><a href="{{ route('admin.categories.create') }}" class="btn btn-rose">+ Add category</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th></th><th>Name</th><th>Slug</th><th>Products</th><th>Menu</th><th>Home</th><th>SEO</th><th></th></tr></thead>
  <tbody>
    @forelse($categories as $c)
      <tr>
        <td><img src="{{ $c->image_url }}" class="thumb" alt=""></td>
        <td style="padding-left: {{ 14 + $c->depth * 22 }}px"><a href="{{ route('admin.categories.edit', $c) }}" style="font-weight:500">{{ $c->depth ? '— ' : '' }}{{ $c->name }}</a> @unless($c->is_active)<span class="pill">Hidden</span>@endunless</td>
        <td class="link-muted">{{ $c->slug }}</td>
        <td>{{ $counts[$c->id] ?? 0 }}</td>
        <td>{!! $c->show_in_menu ? '✓' : '—' !!}</td>
        <td>{!! $c->is_featured ? '★' : '—' !!}</td>
        <td><div class="score-ring sm" style="--v: {{ $c->seo_score }}; --c: {{ $c->seo_score >= 80 ? 'var(--good)' : ($c->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $c->seo_score }}</span></div></td>
        <td><div class="actions"><a href="{{ route('admin.categories.edit', $c) }}" class="link">Edit</a><a href="{{ $c->url }}" target="_blank">View</a>
          <form method="post" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Delete this category? Sub-categories become top level.">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="8" class="link-muted">No categories yet.</td></tr>@endforelse
  </tbody>
</table></div></div>
@endsection
