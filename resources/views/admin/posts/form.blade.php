@extends('admin.layout')
@section('title', $post->exists ? 'Edit post' : 'Write post')

@section('content')
<div class="page-head"><h1>{{ $post->exists ? 'Edit post' : 'Write a blog post' }}</h1>@if($post->exists)<a href="{{ $post->url }}" target="_blank" class="btn btn-light btn-sm">↗ View</a>@endif</div>
<form method="post" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" data-seo-form>
  @csrf @if($post->exists) @method('PUT') @endif
  <div class="editor">
    <div>
      <div class="card"><div class="card-b">
        <input class="input input-lg" name="title" value="{{ old('title', $post->title) }}" placeholder="Post title" required data-slug-source>
        <div class="permalink">Permalink: <span>{{ url('/blog') }}/</span><input name="slug" value="{{ old('slug', $post->slug) }}" data-slug-input data-slug-type="post" data-id="{{ $post->id }}"></div>
      </div></div>
      <div class="card"><div class="card-h"><h3>Content</h3><span class="link-muted" data-wordcount="description"></span></div>
        <div class="card-b"><div data-rich="content" data-placeholder="Write your article… Use H2/H3 headings and link to products."></div><textarea name="content" hidden>{{ old('content', $post->content) }}</textarea></div></div>
      <div class="card"><div class="card-h"><h3>Excerpt</h3></div><div class="card-b"><textarea name="excerpt" rows="3" class="input" placeholder="Short summary shown on the blog listing">{{ old('excerpt', $post->excerpt) }}</textarea></div></div>
      @include('admin.partials.seo-box', ['model' => $post, 'type' => 'post', 'urlBase' => url('/blog').'/'])
    </div>
    <div class="editor-side">
      <div class="card"><div class="card-h"><h3>Publish</h3><div class="score-ring sm" data-score-ring><span data-score-text>{{ $post->seo_score }}</span></div></div><div class="card-b">
        <div class="field"><label>Author</label><label>Image ALT text<input name="image_alt" value="{{ old('image_alt', $post->image_alt) }}" placeholder="Descriptive ALT text"></label><input name="author" value="{{ old('author', $post->author) }}"></div>
        <div class="field"><label>Publish date</label><input type="datetime-local" name="published_at" value="{{ old('published_at', optional($post->published_at)->format('Y-m-d\TH:i')) }}"></div>
        <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $post->is_active))><i></i> Published</label>
        <button class="btn btn-rose btn-block">{{ $post->exists ? 'Update' : 'Publish post' }}</button>
      </div></div>
      <div class="card"><div class="card-h"><h3>Featured image</h3></div><div class="card-b">
        <div class="img-preview" data-featured-preview @if(! $post->image) hidden @endif><img id="postImg" src="{{ $post->image ? $post->image_url : '' }}" alt=""></div>
        <label class="img-drop"><input type="file" name="image_file" accept="image/*" data-preview="#postImg" onchange="this.closest('.card-b').querySelector('[data-featured-preview]').hidden=false">📷 Upload image</label>
      </div></div>
    </div>
  </div>
</form>
@endsection
