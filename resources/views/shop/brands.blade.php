@extends('layouts.app')

@section('content')
<section class="page-hero">
  <span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="container">
    @include('partials.crumbs')
    <h1>Shop by Brand</h1>
    <p class="intro">100% authentic products from the world's most-loved beauty brands.</p>
    <div class="subcats">@foreach($brands->keys() as $letter)<a href="#letter-{{ $letter }}">{{ $letter }}</a>@endforeach</div>
  </div>
</section>
<div class="container" style="padding-top:40px">
  @foreach($brands as $letter => $group)
    <section id="letter-{{ $letter }}" style="margin-bottom:36px" class="reveal">
      <h2 class="section-title" style="font-size:2rem;margin-bottom:16px"><span class="text-grad">{{ $letter }}</span></h2>
      <div class="grid cols-5">
        @foreach($group as $b)
          <a href="{{ $b->url }}" class="brand-pill" style="min-width:0;flex-direction:column;height:auto;padding:22px;gap:6px">
            @if($b->logo)<img src="{{ $b->logo_url }}" alt="{{ $b->name }}" loading="lazy">@else<span>{{ $b->name }}</span>@endif
            <small class="muted" style="font-family:var(--sans);font-size:.8rem">{{ $b->products_count }} products</small>
          </a>
        @endforeach
      </div>
    </section>
  @endforeach
</div>
@endsection
