@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><div class="container"><h1>My Wishlist</h1><p class="intro">Your saved favourites, all in one place.</p></div></section>
<div class="container" style="padding-top:36px">
  @if($products->count())
    <div class="grid" data-stagger>@foreach($products as $p)@include('partials.product-card', ['p' => $p])@endforeach</div>
  @else
    <div class="empty"><div class="ic"><svg class="icon" width="36" height="36"><use href="#i-heart"/></svg></div><h2>Your wishlist is empty</h2><p class="muted">Tap the heart on any product to save it here.</p><a href="{{ route('shop') }}" class="btn btn-rose">Discover products</a></div>
  @endif
</div>
@endsection
