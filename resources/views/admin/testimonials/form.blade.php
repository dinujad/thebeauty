@extends('admin.layout')
@section('title', 'Testimonial')

@section('content')
<div class="page-head"><h1>{{ $testimonial->exists ? 'Edit testimonial' : 'Add testimonial' }}</h1><a href="{{ route('admin.testimonials.index') }}" class="btn btn-light btn-sm">← Back</a></div>
<form method="post" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="card" style="max-width:720px">
  @csrf @if($testimonial->exists) @method('PUT') @endif
  <div class="card-b">
    <div class="row">
      <div class="field"><label>Name</label><input name="name" value="{{ old('name', $testimonial->name) }}" required></div>
      <div class="field"><label>Location</label><input name="location" value="{{ old('location', $testimonial->location) }}" placeholder="Colombo"></div>
    </div>
    <div class="field"><label>Testimonial</label><textarea name="body" rows="4" required>{{ old('body', $testimonial->body) }}</textarea></div>
    <div class="field" style="max-width:160px"><label>Rating</label><select name="rating">@for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(old('rating', $testimonial->rating) == $i)>{{ str_repeat('★', $i) }}</option>@endfor</select></div>
    <label class="switch" style="margin-bottom:16px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $testimonial->is_active))><i></i> Visible</label><br>
    <button class="btn btn-rose">Save</button>
  </div>
</form>
@endsection
