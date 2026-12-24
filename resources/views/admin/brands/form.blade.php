@extends('admin.layout')
@section('title', $brand->exists ? 'Edit brand' : 'Add brand')

@section('content')
<div class="page-head"><h1>{{ $brand->exists ? 'Edit brand' : 'Add brand' }}</h1>@if($brand->exists)<a href="{{ $brand->url }}" target="_blank" class="btn btn-light btn-sm">↗ View</a>@endif</div>
<form method="post" enctype="multipart/form-data" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" data-seo-form>
  @csrf @if($brand->exists) @method('PUT') @endif
  <div class="editor">
    <div>
      <div class="card"><div class="card-b">
        <input class="input input-lg" name="name" value="{{ old('name', $brand->name) }}" placeholder="Brand name" required data-slug-source>
        <div class="permalink">Permalink: <span>{{ url('/brand') }}/</span><input name="slug" value="{{ old('slug', $brand->slug) }}" data-slug-input data-slug-type="brand" data-id="{{ $brand->id }}"></div>
      </div></div>
      <div class="card"><div class="card-h"><h3>About the brand</h3><span class="link-muted" data-wordcount="description"></span></div>
        <div class="card-b"><div data-rich="description" data-placeholder="Brand story, philosophy, hero products…"></div><textarea name="description" hidden>{{ old('description', $brand->description) }}</textarea></div></div>
      @include('admin.partials.seo-box', ['model' => $brand, 'type' => 'brand', 'urlBase' => url('/brand').'/'])
    </div>
    <div class="editor-side">
      <div class="card"><div class="card-h"><h3>Publish</h3><div class="score-ring sm" data-score-ring><span data-score-text>{{ $brand->seo_score }}</span></div></div><div class="card-b">
        <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))><i></i> Active</label>
        <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $brand->is_featured))><i></i> Featured on homepage</label>
        <button class="btn btn-rose btn-block">{{ $brand->exists ? 'Update' : 'Create brand' }}</button>
      </div></div>
      <div class="card"><div class="card-h"><h3>Logo</h3></div><div class="card-b">
        <div class="img-preview" data-featured-preview @if(! $brand->logo) hidden @endif><img id="brandLogo" src="{{ $brand->logo_url }}" alt="" style="object-fit:contain;background:#fff"></div>
        <label class="img-drop"><input type="file" name="logo_file" accept="image/*" data-preview="#brandLogo" onchange="this.closest('.card-b').querySelector('[data-featured-preview]').hidden=false">Upload logo (PNG/SVG)</label>
      </div></div>
    </div>
  </div>
</form>
@endsection
