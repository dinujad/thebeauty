@extends('admin.layout')
@section('title', 'Pages')

@section('content')
<div class="page-head"><h1>Pages</h1><a href="{{ route('admin.pages.create') }}" class="btn btn-rose">+ Add page</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Title</th><th>URL</th><th>Footer</th><th>SEO</th><th>Status</th><th></th></tr></thead>
  <tbody>
    @forelse($pages as $p)
      <tr>
        <td><a href="{{ route('admin.pages.edit', $p) }}" style="font-weight:500">{{ $p->title }}</a></td>
        <td class="link-muted">/pages/{{ $p->slug }}</td>
        <td>{!! $p->show_in_footer ? '✓' : '—' !!}</td>
        <td><div class="score-ring sm" style="--v: {{ $p->seo_score }}; --c: {{ $p->seo_score >= 80 ? 'var(--good)' : ($p->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $p->seo_score }}</span></div></td>
        <td><span class="pill {{ $p->is_active ? 'green' : '' }}">{{ $p->is_active ? 'Published' : 'Draft' }}</span></td>
        <td><div class="actions"><a href="{{ route('admin.pages.edit', $p) }}" class="link">Edit</a><a href="{{ $p->url }}" target="_blank">View</a>
          <form method="post" action="{{ route('admin.pages.destroy', $p) }}" data-confirm="Delete this page?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No pages yet.</td></tr>@endforelse
  </tbody>
</table></div></div>
@endsection
