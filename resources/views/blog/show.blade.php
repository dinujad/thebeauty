@extends('layouts.app')

@section('content')
<article>
  <section class="page-hero"><span class="blob blob-1"></span><div class="container" style="max-width:860px">@include('partials.crumbs')<h1>{{ $post->title }}</h1><p class="intro">{{ optional($post->published_at)->format('F d, Y') }} · By {{ $post->author ?: 'Beauty Team' }} · {{ max(1, (int) ceil(str_word_count(strip_tags($post->content)) / 220)) }} min read</p></div></section>
  <div class="container" style="max-width:860px;padding-top:34px">
    @if($post->image)<img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" style="border-radius:24px;width:100%;margin-bottom:30px" width="1200" height="700">@endif
    <div class="prose">{!! $post->content !!}</div>
  </div>
</article>
@if($products->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Shop the edit', 'title' => 'Products we <em>love</em>', 'link' => route('shop')])
  <div class="grid">@foreach($products as $p)@include('partials.product-card', ['p' => $p])@endforeach</div>
</section>
@endif
@if($recent->count())
<section class="section container">
  @include('partials.section-head', ['eyebrow' => 'Keep reading', 'title' => 'More from the <em>blog</em>'])
  <div class="grid cols-3">
    @foreach($recent as $r)
      <a href="{{ $r->url }}" class="post-card"><div class="pm"><img src="{{ $r->image_url }}" alt="{{ $r->image_alt ?: $r->title }}" loading="lazy"></div><div class="pb"><h3>{{ $r->title }}</h3><p>{{ str_limit_words($r->excerpt ?: $r->content, 18) }}</p></div></a>
    @endforeach
  </div>
</section>
@endif
@endsection
