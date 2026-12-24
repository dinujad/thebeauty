@extends('layouts.app')

@section('content')
<section class="page-hero"><span class="blob blob-1"></span><div class="container" style="max-width:900px">@include('partials.crumbs')<h1>{{ $page->title }}</h1></div></section>
<div class="container prose" style="max-width:900px;padding-top:36px">{!! $page->content !!}</div>
@endsection
