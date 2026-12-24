<ol class="crumbs">
  @foreach(seo()->breadcrumbs as $c)
    <li>@if($c['url'] && ! $loop->last)<a href="{{ $c['url'] }}">{{ $c['name'] }}</a>@else<span aria-current="page">{{ $c['name'] }}</span>@endif</li>
  @endforeach
</ol>
