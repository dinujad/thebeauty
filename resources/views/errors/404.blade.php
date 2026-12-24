@extends('layouts.app')

@section('content')
<div class="auth-wrap"><span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="center reveal in">
    <h1 style="font-size:clamp(5rem,14vw,9rem);margin:0" class="text-grad">404</h1>
    <h2>Oops! This page took a beauty nap</h2>
    <p class="muted">The page you're looking for doesn't exist or has moved.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap"><a href="{{ url('/') }}" class="btn btn-rose">Back to home</a><a href="{{ route('shop') }}" class="btn btn-outline">Shop all</a></div>
  </div>
</div>
@endsection
