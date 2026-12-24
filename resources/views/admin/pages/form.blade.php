@extends('admin.layout')
@section('title', $page->exists ? 'Edit page' : 'Add page')

@section('content')
<div class="page-head"><h1>{{ $page->exists ? 'Edit page' : 'Add page' }}</h1>@if($page->exists)<a href="{{ $page->url }}" target="_blank" class="btn btn-light btn-sm">↗ View</a>@endif</div>
<form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data" data-seo-form>
  @csrf @if($page->exists) @method('PUT') @endif
  <div class="editor">
    <div>
      <div class="card"><div class="card-b">
        <input class="input input-lg" name="title" value="{{ old('title', $page->title) }}" placeholder="Page title" required data-slug-source>
        <div class="permalink">Permalink: <span>{{ url('/pages') }}/</span><input name="slug" value="{{ old('slug', $page->slug) }}" data-slug-input data-slug-type="page" data-id="{{ $page->id }}"></div>
      </div></div>
      <div class="card"><div class="card-h"><h3>Content</h3><span class="link-muted" data-wordcount="description"></span></div>
        <div class="card-b"><div data-rich="content"></div><textarea name="content" hidden>{{ old('content', $page->content) }}</textarea></div></div>
      @include('admin.partials.seo-box', ['model' => $page, 'type' => 'page', 'urlBase' => url('/pages').'/'])
    </div>
    <div class="editor-side">
      <div class="card"><div class="card-h"><h3>Publish</h3><div class="score-ring sm" data-score-ring><span data-score-text>{{ $page->seo_score }}</span></div></div><div class="card-b">
        <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active))><i></i> Published</label>
        <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))><i></i> Link in footer</label>
        <button class="btn btn-rose btn-block">{{ $page->exists ? 'Update' : 'Publish page' }}</button>
      </div></div>
    </div>
  </div>
</form>
@endsection
