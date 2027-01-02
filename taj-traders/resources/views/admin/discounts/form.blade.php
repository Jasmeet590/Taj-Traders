@extends('layouts.admin')
@section('title', $product ? 'Edit discount' : 'Add discount')
@section('content')
<h1 class="h3 mb-3">{{ $product ? 'Edit discount' : 'Add discount' }}</h1>
@if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Please fix the following:</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $product ? route('admin.discounts.update', $product) : route('admin.discounts.store') }}" class="panel p-3 p-md-4" style="max-width:650px">
  @csrf @if ($product) @method('PUT') @endif
  <div class="mb-3">
    @if ($product)
      <span class="form-label d-block">Product</span>
      <p class="mb-0"><strong>{{ $product->name }}</strong> <span class="text-secondary">(regular price @rupee($product->price))</span></p>
    @else
      <fieldset><legend class="form-label fs-6">Products</legend>
        <div class="border rounded p-2" style="max-height: 250px; overflow-y: auto">
          @forelse ($products as $option)
            <div class="form-check"><input class="form-check-input" type="checkbox" name="product_ids[]" id="discount-product-{{ $option->id }}" value="{{ $option->id }}" @checked(in_array($option->id, old('product_ids', [])))><label class="form-check-label" for="discount-product-{{ $option->id }}">{{ $option->name }} — ₹{{ number_format((float) $option->price, 2) }}{{ $option->sale_price !== null ? ' (existing discount)' : '' }}{{ ! $option->is_active ? ' (inactive)' : '' }}</label></div>
          @empty <p class="mb-0 text-secondary">No products available.</p> @endforelse
        </div>
      </fieldset><div class="form-text">Select one or more products. Saving replaces any existing product-specific discounts.</div>
    @endif
  </div>
  <div class="mb-3"><label class="form-label" for="discount_type">Discount type</label>
    <select id="discount_type" name="discount_type" class="form-select"><option value="price" @selected(old('discount_type', 'price') === 'price')>Sale price (₹)</option><option value="percentage" @selected(old('discount_type') === 'percentage')>Percentage off</option></select>
  </div>
  <div class="mb-3" id="sale-price-field"><label class="form-label" for="sale_price">Sale price (₹)</label>
    <input id="sale_price" name="sale_price" type="number" min="0" step="0.01" class="form-control" value="{{ old('sale_price', $product?->sale_price) }}">
    <div class="form-text">The same sale price must be lower than every selected product’s regular price.</div>
  </div>
  <div class="mb-3" id="percentage-field"><label class="form-label" for="percentage">Discount (%)</label>
    <input id="percentage" name="percentage" type="number" min="0.01" max="100" step="0.01" class="form-control" value="{{ old('percentage') }}">
    <div class="form-text">Calculated from each regular price and saved as a fixed sale price. Reapply if a regular price changes.</div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-sm-6"><label class="form-label" for="sale_starts_at">Starts at (optional)</label><input id="sale_starts_at" type="datetime-local" name="sale_starts_at" class="form-control" value="{{ old('sale_starts_at', $product?->sale_starts_at?->format('Y-m-d\TH:i')) }}"></div>
    <div class="col-sm-6"><label class="form-label" for="sale_ends_at">Ends at (optional)</label><input id="sale_ends_at" type="datetime-local" name="sale_ends_at" class="form-control" value="{{ old('sale_ends_at', $product?->sale_ends_at?->format('Y-m-d\TH:i')) }}"></div>
  </div>
  <p class="form-text">Times are in {{ config('app.timezone') }}. Leave blank to start immediately or run without an end date. The offer ends at the specified time.</p>
  <button type="submit" class="btn btn-gold">Save discount</button> <a href="{{ route('admin.discounts.index') }}" class="btn btn-link">Cancel</a>
</form>
@endsection
@push('scripts')
<script>
const discountType = document.getElementById('discount_type');
function updateDiscountFields() {
  document.getElementById('sale-price-field').hidden = discountType.value !== 'price';
  document.getElementById('percentage-field').hidden = discountType.value !== 'percentage';
  document.getElementById('sale_price').disabled = discountType.value !== 'price';
  document.getElementById('percentage').disabled = discountType.value !== 'percentage';
}
discountType.addEventListener('change', updateDiscountFields);
updateDiscountFields();
</script>
@endpush
