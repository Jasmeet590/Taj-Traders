@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<h1 class="h3 mb-3">Categories</h1>
<div class="row g-4">
  <div class="col-lg-4"><div class="panel p-3">
    <h2 class="h5">Add category</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}">@csrf
      <div class="mb-3"><label class="form-label" for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="mb-3"><label class="form-label" for="description">Description <span class="text-secondary small">(optional)</span></label>
        <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea></div>
      <button class="btn btn-gold w-100">Add category</button>
    </form>
  </div></div>
  <div class="col-lg-8"><div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Name</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@forelse ($categories as $c)
      <tr><td><strong>{{ $c->name }}</strong></td><td>{{ $c->products_count }}</td>
        <td><span class="badge {{ $c->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
        <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-taj" href="{{ route('admin.categories.edit', $c) }}">Edit</a>
          <form class="d-inline" method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty<tr><td colspan="4" class="text-center text-secondary py-4">No categories yet. Add your first one.</td></tr>@endforelse</tbody>
  </table></div></div><div class="mt-3">{{ $categories->links() }}</div></div>
</div>
@endsection
