@extends('layouts.app')

@section('content')
<div class="auth-wrap"><span class="blob blob-1"></span><span class="blob blob-2"></span>
  <div class="auth-card reveal">
    <h1>Join the glow club</h1>
    <p class="muted center">Create an account for faster checkout and order tracking.</p>
    <form method="post" action="{{ route('register') }}">
      @csrf
      <div class="field"><label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="phone">Mobile (optional)</label><input id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel"></div>
      <div class="row-2">
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="new-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password_confirmation">Confirm</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
      </div>
      <button class="btn btn-rose btn-block">Create account</button>
    </form>
    <p class="center muted" style="margin-top:20px">Already have an account? <a href="{{ route('login') }}" style="color:var(--rose);font-weight:500">Log in</a></p>
  </div>
</div>
@endsection
