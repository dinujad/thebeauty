@extends('admin.layout')
@section('title', 'Redirect')

@section('content')
<div class="page-head"><h1>{{ $redirect->exists ? 'Edit redirect' : 'Add redirect' }}</h1><a href="{{ route('admin.redirects.index') }}" class="btn btn-light btn-sm">← All redirects</a></div>
<form method="post" action="{{ $redirect->exists ? route('admin.redirects.update', $redirect) : route('admin.redirects.store') }}" class="card" style="max-width:720px">
  @csrf @if($redirect->exists) @method('PUT') @endif
  <div class="card-b">
    <div class="field"><label>From (old path)</label><input name="from_path" value="{{ old('from_path', $redirect->from_path) }}" placeholder="/old-product-url" required></div>
    <div class="field"><label>To (new path or full URL)</label><input name="to_path" value="{{ old('to_path', $redirect->to_path) }}" placeholder="/product/new-product-url" required></div>
    <div class="field" style="max-width:260px"><label>Type</label><select name="status_code">@foreach([301 => '301 Permanent (recommended)', 302 => '302 Temporary', 307 => '307 Temporary', 308 => '308 Permanent'] as $k => $l)<option value="{{ $k }}" @selected(old('status_code', $redirect->status_code) == $k)>{{ $l }}</option>@endforeach</select></div>
    <button class="btn btn-rose">Save redirect</button>
  </div>
</form>
@endsection
