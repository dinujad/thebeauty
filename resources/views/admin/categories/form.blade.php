@extends('admin.layout')
@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
<div class="page-head"><h1>{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>@if($category->exists)<a href="{{ $category->url }}" target="_blank" class="btn btn-light btn-sm">↗ View</a>@endif</div>
<form method="post" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" data-seo-form>
  @csrf @if($category->exists) @method('PUT') @endif
  <div class="editor">
    <div>
      <div class="card"><div class="card-b">
        <input class="input input-lg" name="name" value="{{ old('name', $category->name) }}" placeholder="Category name" required data-slug-source>
        <div class="permalink">Permalink: <span>{{ url('/category') }}/</span><input name="slug" value="{{ old('slug', $category->slug) }}" data-slug-input data-slug-type="category" data-id="{{ $category->id }}"></div>
      </div></div>
      <div class="card"><div class="card-h"><h3>Description (shown on the category page — great for SEO)</h3><span class="link-muted" data-wordcount="description"></span></div>
        <div class="card-b"><div data-rich="description" data-placeholder="Introduce this category: what it includes, who it's for, top brands…"></div><textarea name="description" hidden>{{ old('description', $category->description) }}</textarea></div></div>
      @include('admin.partials.seo-box', ['model' => $category, 'type' => 'category', 'urlBase' => url('/category').'/'])
    </div>
    <div class="editor-side">
      <div class="card"><div class="card-h"><h3>Publish</h3><div class="score-ring sm" data-score-ring><span data-score-text>{{ $category->seo_score }}</span></div></div><div class="card-b">
        <div class="field"><label>Parent category</label><select name="parent_id"><option value="">— None (top level) —</option>@foreach($parents as $c)@if($c->id !== $category->id)<option value="{{ $c->id }}" @selected(old('parent_id', $category->parent_id) == $c->id)>{{ str_repeat('— ', $c->depth) }}{{ $c->name }}</option>@endif @endforeach</select></div>
        <div class="field"><label>Sort order</label><input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
        <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))><i></i> Active</label>
        <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $category->show_in_menu))><i></i> Show in main menu</label>
        <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $category->is_featured))><i></i> Show on homepage</label>
        <button class="btn btn-rose btn-block">{{ $category->exists ? 'Update' : 'Create category' }}</button>
      </div></div>
      <div class="card"><div class="card-h"><h3>Category image</h3></div><div class="card-b">
        <div class="img-preview" data-featured-preview @if(! $category->image) hidden @endif><img id="catImg" src="{{ $category->image ? $category->image_url : '' }}" alt=""></div>
        <label class="img-drop"><input type="file" name="image_file" accept="image/*" data-preview="#catImg" onchange="this.closest('.card-b').querySelector('[data-featured-preview]').hidden=false">📷 Upload image</label>
      </div></div>
    </div>
  </div>
</form>
@endsection
