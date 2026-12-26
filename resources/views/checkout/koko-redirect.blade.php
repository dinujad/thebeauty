@extends('layouts.app')

@section('content')
<div class="container koko-redirect">
  <img src="{{ asset('assets/img/payments/koko.png') }}" alt="Koko" width="160" height="50">
  <h1>Taking you to Koko…</h1>
  <p class="muted">Order <b>#{{ $order->number }}</b>: {{ money($order->total) }}, in 3 interest-free instalments of {{ money(\App\Support\KokoGateway::instalment($order->total)) }}.</p>
  <form id="kokoForm" method="post" action="{{ $action }}">
    @foreach($fields as $name => $value)
      <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <button type="submit" class="btn btn-primary">Continue to Koko</button>
  </form>
</div>
@endsection

@push('scripts')
<script>document.getElementById('kokoForm').submit();</script>
@endpush
