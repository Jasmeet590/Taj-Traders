@extends('layouts.admin')
@section('title', $product ? 'Edit discount' : 'Add discount')
@section('content')
<h1 class="h3 mb-3">{{ $product ? 'Edit discount' : 'Add discount' }}</h1>
@if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Please fix the following:</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $product ? route('admin.discounts.update', $product) : route('admin.discounts.store') }}" class="panel p-3 p-md-4" style="max-width:650px">
  @csrf @if ($product) @method('PUT') @endif
  <div class="mb-3"><label class="form-label" for="discount-product">Product</label>
    @if ($product)
      <p class="mb-0"><strong>{{ $product->name }}</strong> <span class="text-secondary">(regular price @rupee($product->price))</span></p>
    @else
      <select id="discount-product" name="product_id" class="form-select" required><option value="">Choose a product</option>
        @foreach ($products as $option)<option value="{{ $option->id }}" @selected(old('product_id') == $option->id)>{{ $option->name }} — ₹{{ number_format((float) $option->price, 2) }}{{ $option->sale_price !== null ? ' (existing discount)' : '' }}{{ ! $option->is_active ? ' (inactive)' : '' }}</option>@endforeach
      </select><div class="form-text">Saving an offer for a product replaces its existing discount.</div>
    @endif
  </div>
  <div class="mb-3"><label class="form-label" for="sale_price">Sale price (₹)</label>
    <input id="sale_price" name="sale_price" type="number" min="0" step="0.01" class="form-control" value="{{ old('sale_price', $product?->sale_price) }}" required>
    <div class="form-text">Must be lower than the product’s regular price.</div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-sm-6"><label class="form-label" for="sale_starts_at">Starts at (optional)</label><input id="sale_starts_at" type="datetime-local" name="sale_starts_at" class="form-control" value="{{ old('sale_starts_at', $product?->sale_starts_at?->format('Y-m-d\TH:i')) }}"></div>
    <div class="col-sm-6"><label class="form-label" for="sale_ends_at">Ends at (optional)</label><input id="sale_ends_at" type="datetime-local" name="sale_ends_at" class="form-control" value="{{ old('sale_ends_at', $product?->sale_ends_at?->format('Y-m-d\TH:i')) }}"></div>
  </div>
  <p class="form-text">Times are in {{ config('app.timezone') }}. Leave blank to start immediately or run without an end date. The offer ends at the specified time.</p>
  <button type="submit" class="btn btn-gold">Save discount</button> <a href="{{ route('admin.discounts.index') }}" class="btn btn-link">Cancel</a>
</form>
@endsection
