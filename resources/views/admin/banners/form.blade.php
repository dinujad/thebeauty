@extends('admin.layout')
@section('title', 'Banner')

@section('content')
<div class="page-head"><h1>{{ $banner->exists ? 'Edit banner' : 'Add banner' }}</h1><a href="{{ route('admin.banners.index') }}" class="btn btn-light btn-sm">← All banners</a></div>
<form method="post" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="card" style="max-width:900px">
  @csrf @if($banner->exists) @method('PUT') @endif
  <div class="card-b">
    <div class="row">
      <div class="field"><label>Position</label><select name="position"><option value="hero" @selected($banner->position === 'hero')>Hero slider (1920×640)</option><option value="promo" @selected($banner->position === 'promo')>Promo tile (800×600)</option><option value="strip" @selected($banner->position === 'strip')>Full-width strip under slider (1920×200)</option></select></div>
      <div class="field"><label>Text theme</label><select name="theme"><option value="light" @selected($banner->theme === 'light')>Light image (dark text)</option><option value="dark" @selected($banner->theme === 'dark')>Dark image (white text)</option><option value="image" @selected($banner->theme === 'image')>Full designed banner (no text overlay)</option></select></div>
    </div>
    <div class="row">
      <div class="field"><label>Eyebrow (small label)</label><input name="eyebrow" value="{{ old('eyebrow', $banner->eyebrow) }}" placeholder="e.g. New arrival"></div>
      <div class="field"><label>Title</label><input name="title" value="{{ old('title', $banner->title) }}" placeholder="Glow like *never* before"></div>
    </div>
    <div class="field"><label>Subtitle</label><input name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}"></div>
    <div class="row-3">
      <div class="field"><label>Button text</label><input name="button_text" value="{{ old('button_text', $banner->button_text) }}" placeholder="Shop now"></div>
      <div class="field"><label>Link</label><input name="link" value="{{ old('link', $banner->link) }}" placeholder="/category/skincare"></div>
      <div class="field"><label>Sort order</label><input type="number" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 0) }}"></div>
    </div>
    <div class="row">
      <div class="field"><label>Desktop image</label>
        <img id="bImg" src="{{ $banner->image ? media($banner->image) : '' }}" alt="" style="width:100%;border-radius:10px;margin-bottom:8px" @if(! $banner->image) hidden @endif>
        <label class="img-drop"><input type="file" name="image_file" accept="image/*" data-preview="#bImg">Upload image</label>
        <input name="image_url" class="input" style="margin-top:8px" placeholder="…or paste an image URL" value="{{ str_starts_with((string) $banner->image, 'http') ? $banner->image : '' }}"></div>
      <div class="field"><label>Mobile image (optional, square)</label>
        <img id="bmImg" src="{{ $banner->mobile_image ? media($banner->mobile_image) : '' }}" alt="" style="width:50%;border-radius:10px;margin-bottom:8px" @if(! $banner->mobile_image) hidden @endif>
        <label class="img-drop"><input type="file" name="mobile_image_file" accept="image/*" data-preview="#bmImg">Upload mobile image</label></div>
    </div>
    <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))><i></i> Active</label><br>
    <button class="btn btn-rose">Save banner</button>
  </div>
</form>
@endsection
