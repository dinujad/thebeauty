@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><span class="blob blob-2"></span><div class="container">@include('partials.crumbs')<h1>Get in touch</h1><p class="intro">Our beauty advisors are happy to help you choose the perfect products.</p></div></section>
<div class="container" style="padding-top:40px">
  <div class="grid cols-3" data-stagger>
    @if(setting('contact_phone'))<a class="usp" href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}"><span class="usp-icon"><svg class="icon"><use href="#i-phone"/></svg></span><div><b>Call us</b><small>{{ setting('contact_phone') }}</small></div></a>@endif
    @if(setting('contact_whatsapp'))<a class="usp" href="https://wa.me/{{ preg_replace('/\D/', '', setting('contact_whatsapp')) }}" target="_blank" rel="noopener"><span class="usp-icon"><svg class="icon" style="fill:currentColor;stroke:none"><use href="#b-whatsapp"/></svg></span><div><b>WhatsApp</b><small>{{ setting('contact_whatsapp') }}</small></div></a>@endif
    @if(setting('contact_email'))<a class="usp" href="mailto:{{ setting('contact_email') }}"><span class="usp-icon"><svg class="icon"><use href="#i-mail"/></svg></span><div><b>Email</b><small>{{ setting('contact_email') }}</small></div></a>@endif
  </div>
  @if(setting('contact_address'))<div class="panel" style="margin-top:24px"><h3>Visit us</h3><p class="muted">{{ setting('contact_address') }}</p></div>@endif
</div>
@endsection
