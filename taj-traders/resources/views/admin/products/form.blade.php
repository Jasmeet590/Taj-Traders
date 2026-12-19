@extends('layouts.admin')
@php $editing = $product->exists; @endphp
@section('title', $editing ? 'Edit product' : 'Add product')
@section('content')
<h1 class="h3 mb-3">{{ $editing ? 'Edit product' : 'Add product' }}</h1>
@if ($errors->any())
  <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
@csrf @if ($editing) @method('PUT') @endif
<div class="row g-4">
  <div class="col-lg-8"><div class="panel p-3 p-md-4">
    <div class="mb-3"><label class="form-label" for="name">Product name</label>
      <input id="name" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
    <div class="mb-3"><label class="form-label" for="short_description">Short description</label>
      <input id="short_description" name="short_description" maxlength="255" value="{{ old('short_description', $product->short_description) }}" class="form-control @error('short_description') is-invalid @enderror"></div>
    <div class="mb-3"><label class="form-label" for="description">Full description</label>
      <textarea id="description" name="description" rows="6" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea></div>
    <div class="mb-3"><label class="form-label" for="images">Product images <span class="text-secondary small">(JPG, PNG or WebP, up to 2 MB each, max 8. The first image is the main image.)</span></label>
      <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"></div>
    @if ($editing && $product->images->isNotEmpty())
      <div class="d-flex flex-wrap gap-3">
        @foreach ($product->images as $img)
          <label class="text-center small"><img src="{{ $img->url }}" alt="" class="cart-img" style="width:88px;height:88px"><span class="d-block"><input type="checkbox" name="remove_images[]" value="{{ $img->id }}" class="form-check-input"> Remove</span></label>
        @endforeach
      </div>
    @endif
  </div></div>
  <div class="col-lg-4"><div class="panel p-3 p-md-4">
    <div class="mb-3"><label class="form-label" for="category_id">Category</label>
      <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
        <option value="">No category</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
      </select><div class="form-text"><a href="{{ route('admin.categories.index') }}">Manage categories</a></div></div>
    <div class="mb-3"><label class="form-label" for="price">Price (₹)</label>
      <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="form-control @error('price') is-invalid @enderror" required></div>
    <div class="mb-3"><label class="form-label" for="stock">Stock quantity</label>
      <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror" required></div>
    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active))><label class="form-check-label" for="is_active">Active (visible in store)</label></div>
    <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))><label class="form-check-label" for="is_featured">Featured on homepage</label></div>
    <button class="btn btn-gold w-100">{{ $editing ? 'Save changes' : 'Add product' }}</button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-link w-100">Cancel</a>
  </div></div>
</div>
</form>
@endsection
