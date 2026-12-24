@extends('admin.layout')
@section('title', 'Coupon')

@section('content')
<div class="page-head"><h1>{{ $coupon->exists ? 'Edit coupon' : 'Add coupon' }}</h1><a href="{{ route('admin.coupons.index') }}" class="btn btn-light btn-sm">← All coupons</a></div>
<form method="post" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card" style="max-width:720px">
  @csrf @if($coupon->exists) @method('PUT') @endif
  <div class="card-b">
    <div class="field"><label>Coupon code</label><div style="display:flex;gap:8px"><input name="code" id="code" value="{{ old('code', $coupon->code) }}" required style="text-transform:uppercase;font-weight:600"><button type="button" class="btn btn-light" onclick="document.getElementById('code').value='GLOW'+Math.random().toString(36).slice(2,7).toUpperCase()">Generate</button></div></div>
    <div class="row">
      <div class="field"><label>Discount type</label><select name="type">@foreach(['percent' => 'Percentage discount', 'fixed' => 'Fixed cart discount', 'free_shipping' => 'Free shipping'] as $k => $l)<option value="{{ $k }}" @selected(old('type', $coupon->type) === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="field"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $coupon->amount) }}"></div>
    </div>
    <div class="row-3">
      <div class="field"><label>Minimum spend</label><input type="number" step="0.01" min="0" name="min_spend" value="{{ old('min_spend', $coupon->min_spend) }}" placeholder="No minimum"></div>
      <div class="field"><label>Usage limit</label><input type="number" min="1" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" placeholder="Unlimited"></div>
      <div class="field"><label>Expiry date</label><input type="date" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}"></div>
    </div>
    <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))><i></i> Active</label><br>
    <button class="btn btn-rose">Save coupon</button>
  </div>
</form>
@endsection
