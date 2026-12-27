@php
    $seo = seo();
    $siteName = setting('site_name', config('app.name'));
    $title = $seo->title ?: $siteName;
    $desc = $seo->description ?: setting('site_description');
    $canonical = $seo->canonical ?: url()->current();
    $image = $seo->image ?: (setting('og_default_image') ? media(setting('og_default_image')) : asset('assets/img/logo-mark.svg'));
    $robots = setting('discourage_search') === '1' ? 'noindex,nofollow' : $seo->robots;
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $desc }}">
<meta name="robots" content="{{ $robots }},max-image-preview:large,max-snippet:-1">
<link rel="canonical" href="{{ $canonical }}">
@if($seo->prev)<link rel="prev" href="{{ $seo->prev }}">@endif
@if($seo->next)<link rel="next" href="{{ $seo->next }}">@endif
<link rel="alternate" hreflang="en-lk" href="{{ $canonical }}">

<meta property="og:locale" content="en_US">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:title" content="{{ $seo->ogTitle ?: $title }}">
<meta property="og:description" content="{{ $seo->ogDescription ?: $desc }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $seo->ogTitle ?: $title }}">
@foreach($seo->extraMeta as $prop => $content)
<meta property="{{ $prop }}" content="{{ $content }}">
@endforeach
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->twitterTitle ?: ($seo->ogTitle ?: $title) }}">
<meta name="twitter:description" content="{{ $seo->twitterDescription ?: ($seo->ogDescription ?: $desc) }}">
<meta name="twitter:image" content="{{ $image }}">
@if(setting('twitter_handle'))<meta name="twitter:site" content="{{ setting('twitter_handle') }}">@endif
@if(setting('google_verification'))<meta name="google-site-verification" content="{{ setting('google_verification') }}">@endif
@if(setting('bing_verification'))<meta name="msvalidate.01" content="{{ setting('bing_verification') }}">@endif

@foreach($seo->allSchemas() as $schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endforeach

@if(setting('google_tag_manager_id'))
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ setting('google_tag_manager_id') }}');</script>
@endif
@if(setting('google_analytics_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('google_analytics_id') }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ setting('google_analytics_id') }}');</script>
@endif
@if(setting('facebook_pixel_id'))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ setting('facebook_pixel_id') }}');fbq('track','PageView');</script>
@endif
<script src="/assets/ga4-ecommerce.js" defer></script>
