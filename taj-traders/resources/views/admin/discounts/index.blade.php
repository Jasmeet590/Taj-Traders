@extends('layouts.admin')
@section('title', 'Discounts')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h3 mb-1">Discounts</h1><p class="text-secondary mb-0">Manage site-wide and product-specific offers.</p></div>
  <a href="{{ route('admin.discounts.create') }}" class="btn btn-gold"><i class="bi bi-plus-lg me-1"></i>Add discount</a>
</div>
@if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Please fix the following:</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="panel p-3 p-md-4 mb-4" aria-labelledby="sitewide-heading">
  <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start mb-3">
    <div><h2 id="sitewide-heading" class="h5 mb-1">Site-wide discount</h2><p class="text-secondary small mb-0">Applied to eligible products. Active product-specific discounts take priority and are never combined.</p></div>
    <span class="badge {{ $sitewide->isActiveAt(now()) ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $sitewide->isActiveAt(now()) ? 'Active' : ($sitewide->enabled && $sitewide->starts_at && $sitewide->starts_at->isFuture() ? 'Scheduled' : ($sitewide->enabled && $sitewide->ends_at && $sitewide->ends_at->lte(now()) ? 'Expired' : 'Off')) }}</span>
  </div>
  <form method="POST" action="{{ route('admin.discounts.sitewide') }}">
    @csrf @method('PUT')
    <div class="row g-3 align-items-end">
      <div class="col-sm-4 col-lg-3"><label for="sitewide-percentage" class="form-label">Discount (%)</label><input id="sitewide-percentage" name="percentage" type="number" min="0" max="100" step="0.01" value="{{ old('percentage', $sitewide->percentage) }}" class="form-control" required></div>
      <div class="col-sm-4 col-lg-3"><label for="sitewide-start" class="form-label">Starts at (optional)</label><input id="sitewide-start" name="starts_at" type="datetime-local" value="{{ old('starts_at', $sitewide->starts_at?->format('Y-m-d\TH:i')) }}" class="form-control"></div>
      <div class="col-sm-4 col-lg-3"><label for="sitewide-end" class="form-label">Ends at (optional)</label><input id="sitewide-end" name="ends_at" type="datetime-local" value="{{ old('ends_at', $sitewide->ends_at?->format('Y-m-d\TH:i')) }}" class="form-control"></div>
    </div>
    <input type="hidden" name="enabled" value="0">
    <div class="form-check form-switch my-3"><input class="form-check-input" type="checkbox" role="switch" id="sitewide-enabled" name="enabled" value="1" @checked(old('enabled', $sitewide->enabled))><label class="form-check-label" for="sitewide-enabled">Enable site-wide discount</label></div>
    <p class="form-text">Times use {{ config('app.timezone') }}. Leave dates blank for an immediate, ongoing offer; the end time is exclusive.</p>
    <button type="submit" class="btn btn-taj">Save site-wide discount</button>
  </form>
</section>
<h2 class="h5">Product-specific discounts</h2>
<p class="small text-secondary">Offer times use {{ config('app.timezone') }}. The end time is exclusive. Products in inactive categories remain hidden from the store.</p>
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Product</th><th>Regular price</th><th>Sale price</th><th>Schedule</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>@forelse ($products as $product)
    @php
      $state = $product->sale_price >= $product->price ? 'Invalid price' : ($product->sale_starts_at && $product->sale_starts_at->isFuture() ? 'Scheduled' : ($product->sale_ends_at && $product->sale_ends_at->lte(now()) ? 'Expired' : 'Active'));
    @endphp
    <tr>
      <td>{{ $product->name }} @unless ($product->is_active)<span class="badge text-bg-secondary">Inactive product</span>@endunless</td>
      <td>@rupee($product->price)</td><td>@rupee($product->sale_price)</td>
      <td class="small">{{ $product->sale_starts_at?->format('d M Y, H:i') ?? 'Now' }}<br>to {{ $product->sale_ends_at?->format('d M Y, H:i') ?? 'No end' }}</td>
      <td><span class="badge {{ $state === 'Active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $state }}</span></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-taj" href="{{ route('admin.discounts.edit', $product) }}">Edit</a>
        <form class="d-inline" method="POST" action="{{ route('admin.discounts.destroy', $product) }}" onsubmit="return confirm('Remove this discount?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td>
    </tr>
  @empty<tr><td colspan="6" class="text-center text-secondary py-4">No discounts yet. Add a sale price to get started.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
