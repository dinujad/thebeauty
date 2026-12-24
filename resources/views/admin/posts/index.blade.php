@extends('admin.layout')
@section('title', 'Blog posts')

@section('content')
<div class="page-head"><h1>Blog posts</h1><a href="{{ route('admin.posts.create') }}" class="btn btn-rose">+ Write post</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th></th><th>Title</th><th>Published</th><th>SEO</th><th>Status</th><th></th></tr></thead>
  <tbody>
    @forelse($posts as $p)
      <tr>
        <td><img src="{{ $p->image_url }}" class="thumb" alt=""></td>
        <td><a href="{{ route('admin.posts.edit', $p) }}" style="font-weight:500">{{ $p->title }}</a><div class="link-muted" style="font-size:.8rem">{{ $p->author }}</div></td>
        <td class="link-muted">{{ optional($p->published_at)->format('M d, Y') }}</td>
        <td><div class="score-ring sm" style="--v: {{ $p->seo_score }}; --c: {{ $p->seo_score >= 80 ? 'var(--good)' : ($p->seo_score >= 50 ? 'var(--ok)' : 'var(--bad)') }}"><span>{{ $p->seo_score }}</span></div></td>
        <td><span class="pill {{ $p->is_active ? 'green' : '' }}">{{ $p->is_active ? 'Published' : 'Draft' }}</span></td>
        <td><div class="actions"><a href="{{ route('admin.posts.edit', $p) }}" class="link">Edit</a><a href="{{ $p->url }}" target="_blank">View</a>
          <form method="post" action="{{ route('admin.posts.destroy', $p) }}" data-confirm="Delete this post?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="6" class="link-muted">No posts yet.</td></tr>@endforelse
  </tbody>
</table></div>{{ $posts->links() }}</div>
@endsection
