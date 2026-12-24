@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><span class="blob blob-2"></span><div class="container">@include('partials.crumbs')<h1>The Beauty Blog</h1><p class="intro">Skincare routines, makeup tutorials and honest reviews from our beauty experts.</p></div></section>
<div class="container" style="padding-top:40px">
  @if($posts->count())
    <div class="grid cols-3" data-stagger>
      @foreach($posts as $post)
        <a href="{{ $post->url }}" class="post-card">
          <div class="pm"><img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" loading="lazy"></div>
          <div class="pb"><small>{{ optional($post->published_at)->format('M d, Y') }} · {{ $post->author ?: 'Beauty Team' }}</small><h2 style="font-size:1.25rem;margin:0">{{ $post->title }}</h2><p>{{ str_limit_words($post->excerpt ?: $post->content, 22) }}</p><span class="link-arrow">Read more <svg class="icon" width="16"><use href="#i-arrow"/></svg></span></div>
        </a>
      @endforeach
    </div>
    {{ $posts->links() }}
  @else
    <div class="empty"><h2>No posts yet</h2><p class="muted">Check back soon for beauty tips.</p></div>
  @endif
</div>
@endsection
