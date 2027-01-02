@extends('layouts.app')
@section('title', $product->name.' - Taj Traders')
@section('description', $product->short_description ?? '')
@if ($product->stock > 0) @section('sticky-purchase', '1') @endif

@section('content')
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('shop.index') }}">Products</a></li>
  @if ($product->category)<li class="breadcrumb-item"><a href="{{ route('shop.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>@endif
  <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
</ol></nav>

<div class="row g-4 g-lg-5 product-detail">
  <div class="col-md-7">
    <div class="gallery-main mb-2"><img id="mainImg" src="{{ $product->image_url }}" alt="{{ $product->name }}">@if ($product->discount_label)<span class="discount-badge">{{ $product->discount_label }}</span>@endif</div>
    @if ($product->images->count() > 1)
      <div class="gallery-thumbs d-flex flex-wrap gap-2">
        @foreach ($product->images as $img)
          <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-src="{{ $img->url }}" aria-label="Show image {{ $loop->iteration }}"><img src="{{ $img->url }}" alt=""></button>
        @endforeach
      </div>
    @endif
  </div>
  <div class="col-md-5 product-detail-info">
    @if ($product->category)<span class="cat-label">{{ $product->category->name }}</span>@endif
    <h1 class="product-detail-title">{{ $product->name }}</h1>
    <div class="product-detail-offer">
    <p class="price fs-3 mb-1">@if ($product->on_sale)<span class="visually-hidden">Sale price </span>@endif @rupee($product->effective_price)
      @if ($product->on_sale)<span class="visually-hidden"> Regular price </span><del class="sale-original">@rupee($product->price)</del>@endif
    </p>
    <p class="mb-0">
      @if ($product->stock < 1)<span class="stock-out"><i class="bi bi-x-circle"></i> Out of stock</span>
      @elseif ($product->stock <= 5)<span class="stock-low"><i class="bi bi-exclamation-circle"></i> Only {{ $product->stock }} left in stock</span>
      @else<span class="stock-in"><i class="bi bi-check-circle"></i> In stock ({{ $product->stock }} available)</span>@endif
    </p>
    </div>
    @if ($product->short_description)<p class="product-detail-summary">{{ $product->short_description }}</p>@endif

    @if ($product->stock > 0)
      <form method="POST" action="{{ route('cart.add', $product) }}" class="product-purchase my-4">
        @csrf
        <div class="product-purchase-mobile-price"><span>Price</span><strong>@rupee($product->effective_price)</strong></div>
        <div class="product-purchase-quantity">
          <label for="quantity" class="form-label small mb-1">Quantity</label>
          <input type="number" id="quantity" name="quantity" class="form-control qty-input @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}" min="1" max="{{ min($product->stock, 100) }}" required>
          @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-gold product-purchase-button"><i class="bi bi-bag-plus me-1" aria-hidden="true"></i>Add to cart</button>
      </form>
    @endif

    <div class="product-detail-help">
      <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Cash on Delivery available</span>
      <span><i class="bi bi-headset" aria-hidden="true"></i> Need help? <a href="tel:{{ preg_replace('/\s+/', '', config('store.phone')) }}">{{ config('store.phone') }}</a></span>
    </div>
  </div>
</div>

<section class="mt-5">
  <h2 class="h4">Description</h2>
  <div class="panel p-3" style="max-width:75ch">{!! nl2br(e($product->description ?: $product->short_description)) !!}</div>
</section>

@if ($related->isNotEmpty())
<section class="mt-5">
  <h2 class="h4 mb-3">{{ $product->category ? 'More from '.$product->category->name : 'More products' }}</h2>
  <div class="row g-3">@foreach ($related as $p)<div class="col-6 col-md-3">@include('partials.product-card', ['product' => $p])</div>@endforeach</div>
</section>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('.gallery-thumbs button').forEach(b => b.addEventListener('click', () => {
  document.getElementById('mainImg').src = b.dataset.src;
  document.querySelectorAll('.gallery-thumbs button').forEach(x => x.classList.remove('active'));
  b.classList.add('active');
}));
</script>
@endpush
