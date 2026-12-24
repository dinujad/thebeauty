<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Admin Login · {{ setting('site_name', config('app.name')) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="{{ url('/admin/login') }}">
    @csrf
    <div style="text-align:center;margin-bottom:24px">
      <div style="width:60px;height:60px;border-radius:50%;background:var(--grad);color:#fff;display:grid;place-items:center;margin:0 auto 12px;font:italic 1.8rem Georgia,serif">B</div>
      <h2 style="margin:0">Admin Login</h2>
      <p class="link-muted">{{ setting('site_name', config('app.name')) }} store management</p>
    </div>
    @error('email')<div class="alert alert-error">{{ $message }}</div>@enderror
    <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus></div>
    <div class="field"><label>Password</label><input type="password" name="password" required></div>
    <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
    <button class="btn btn-rose btn-block" style="margin-top:12px;padding:12px">Log in</button>
  </form>
</div>
</body>
</html>
