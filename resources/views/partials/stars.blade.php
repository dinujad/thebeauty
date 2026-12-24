@php $r = (float) ($rating ?? 0); @endphp
<span class="stars" aria-label="Rated {{ number_format($r, 1) }} out of 5">
  @for($i = 1; $i <= 5; $i++)<svg class="{{ $r >= $i - .25 ? '' : 'off' }}"><use href="#s-star"/></svg>@endfor
  @isset($count)<small>({{ $count }})</small>@endisset
</span>
