@if($amount > 0 && ($providers = \App\Support\Instalments::providers()))
  <div class="koko-line"><span>or 3 x <b>{{ money(\App\Support\Instalments::amount($amount)) }}</b></span>
    @foreach($providers as $provider)
      <span class="with">{{ $loop->first ? 'with' : 'or' }} <img src="{{ asset('assets/img/payments/'.$provider['logo']) }}" alt="{{ $provider['name'] }}" width="{{ $provider['width'] }}" height="{{ $provider['height'] }}" loading="lazy"></span>
    @endforeach
  </div>
@endif
