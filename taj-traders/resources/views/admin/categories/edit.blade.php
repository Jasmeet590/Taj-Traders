@extends('layouts.admin')
@section('title', 'Edit category')
@section('content')
<h1 class="h3 mb-3">Edit category</h1>
<div class="panel p-3 p-md-4" style="max-width:560px">
  <form method="POST" action="{{ route('admin.categories.update', $category) }}">@csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="name">Name</label>
      <input id="name" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror" required>
      @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="description">Description</label>
      <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $category->is_active))><label class="form-check-label" for="is_active">Active (visible in store)</label></div>
    <button class="btn btn-gold">Save changes</button> <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Cancel</a>
  </form>
</div>
@endsection
