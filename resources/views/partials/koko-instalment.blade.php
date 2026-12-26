@if(\App\Support\KokoGateway::isAvailable() && $amount > 0)
  <div class="koko-line">or 3 x <b>{{ money(\App\Support\KokoGateway::instalment($amount)) }}</b> with <img src="{{ asset('assets/img/payments/koko.png') }}" alt="Koko" width="48" height="15" loading="lazy"></div>
@endif
