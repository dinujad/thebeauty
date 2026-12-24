@extends('admin.layout')
@section('title', 'Testimonials')

@section('content')
<div class="page-head"><h1>Testimonials</h1><a href="{{ route('admin.testimonials.create') }}" class="btn btn-rose">+ Add testimonial</a></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Name</th><th>Testimonial</th><th>Rating</th><th>Status</th><th></th></tr></thead>
  <tbody>
    @forelse($testimonials as $t)
      <tr>
        <td><b>{{ $t->name }}</b><div class="link-muted" style="font-size:.8rem">{{ $t->location }}</div></td>
        <td style="max-width:480px">{{ Str::limit($t->body, 120) }}</td>
        <td>{{ str_repeat('★', $t->rating) }}</td>
        <td><span class="pill {{ $t->is_active ? 'green' : '' }}">{{ $t->is_active ? 'Visible' : 'Hidden' }}</span></td>
        <td><div class="actions"><a href="{{ route('admin.testimonials.edit', $t) }}" class="link">Edit</a>
          <form method="post" action="{{ route('admin.testimonials.destroy', $t) }}" data-confirm="Delete?">@csrf @method('DELETE')<button class="link-danger">Delete</button></form></div></td>
      </tr>
    @empty<tr><td colspan="5" class="link-muted">No testimonials yet.</td></tr>@endforelse
  </tbody>
</table></div></div>
@endsection
