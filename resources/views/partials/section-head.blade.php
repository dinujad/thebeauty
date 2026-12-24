<div class="section-head reveal {{ $centered ?? false ? 'centered' : '' }}">
  <div>
    @isset($eyebrow)<span class="eyebrow">{{ $eyebrow }}</span>@endisset
    <h2 class="section-title">{!! $title !!}</h2>
    @isset($sub)<p class="section-sub">{{ $sub }}</p>@endisset
  </div>
  @isset($link)<a href="{{ $link }}" class="link-arrow">{{ $linkText ?? 'View all' }} <svg class="icon" width="18"><use href="#i-arrow"/></svg></a>@endisset
</div>
