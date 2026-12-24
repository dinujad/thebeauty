@extends('layouts.app')

@section('content')
<div class="auth-wrap"><span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="auth-card reveal">
    <h1>Welcome back</h1>
    <p class="muted center">Log in to track orders and checkout faster.</p>
    <form method="post" action="{{ url('/login') }}">
      @csrf
      <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      <label class="check" style="margin-bottom:18px"><input type="checkbox" name="remember" value="1"> Remember me</label>
      <button class="btn btn-rose btn-block">Log in</button>
    </form>
    <p class="center muted" style="margin-top:20px">New here? <a href="{{ route('register') }}" style="color:var(--rose);font-weight:500">Create an account</a></p>
  </div>
</div>
@endsection
