@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><div class="container"><h1>Hello, {{ explode(' ', $user->name)[0] }} ✨</h1><p class="intro">Manage your orders and profile.</p></div></section>
<div class="container acc">
  <nav class="acc-nav">
    <a href="#orders" class="active"><svg class="icon"><use href="#i-box"/></svg> My orders</a>
    <a href="#profile"><svg class="icon"><use href="#i-user"/></svg> Profile</a>
    <a href="{{ route('wishlist') }}"><svg class="icon"><use href="#i-heart"/></svg> Wishlist</a>
    @if($user->is_admin)<a href="{{ route('admin.dashboard') }}"><svg class="icon"><use href="#i-sparkle"/></svg> Admin panel</a>@endif
    <form method="post" action="{{ route('logout') }}">@csrf<button><svg class="icon"><use href="#i-logout"/></svg> Log out</button></form>
  </nav>
  <div>
    <h2 id="orders">My orders</h2>
    @if($orders->count())
      <table class="table">
        <thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Items</th><th>Total</th><th></th></tr></thead>
        <tbody>
          @foreach($orders as $o)
            <tr><td><b>#{{ $o->number }}</b></td><td>{{ $o->created_at->format('M d, Y') }}</td><td><span class="status {{ $o->status }}">{{ $o->status_label }}</span></td><td>{{ $o->items_count }}</td><td>{{ money($o->total) }}</td><td><a href="{{ route('account.order', $o->number) }}" class="link-arrow">View</a></td></tr>
          @endforeach
        </tbody>
      </table>
      {{ $orders->links() }}
    @else
      <div class="empty"><p class="muted">You haven't placed any orders yet.</p><a href="{{ route('shop') }}" class="btn btn-rose">Start shopping</a></div>
    @endif

    <div class="panel" id="profile" style="margin-top:36px">
      <h3>Profile details</h3>
      <form method="post" action="{{ route('account.update') }}">
        @csrf
        <div class="row-2">
          <div class="field"><label>Full name</label><input name="name" value="{{ old('name', $user->name) }}" required></div>
          <div class="field"><label>Mobile</label><input name="phone" value="{{ old('phone', $user->phone) }}"></div>
        </div>
        <div class="field"><label>Address</label><input name="address" value="{{ old('address', $user->address) }}"></div>
        <div class="row-2">
          <div class="field"><label>City</label><input name="city" value="{{ old('city', $user->city) }}"></div>
          <div class="field"><label>Postcode</label><input name="postcode" value="{{ old('postcode', $user->postcode) }}"></div>
        </div>
        <div class="row-2">
          <div class="field"><label>New password</label><input type="password" name="password" autocomplete="new-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field"><label>Confirm password</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
        </div>
        <button class="btn btn-rose">Save changes</button>
      </form>
    </div>
  </div>
</div>
@endsection
