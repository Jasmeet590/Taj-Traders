@extends('layouts.app')
@section('title', $product->name.' - Taj Traders')
@section('description', $product->short_description)

@section('content')
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('shop.index') }}">Products</a></li>
  @if ($product->category)<li class="breadcrumb-item"><a href="{{ route('shop.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>@endif
  <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
</ol></nav>

<div class="row g-4">
  <div class="col-md-6">
    <div class="gallery-main mb-2"><img id="mainImg" src="{{ $product->image_url }}" alt="{{ $product->name }}"></div>
    @if ($product->images->count() > 1)
      <div class="gallery-thumbs d-flex flex-wrap gap-2">
        @foreach ($product->images as $img)
          <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-src="{{ $img->url }}" aria-label="Show image {{ $loop->iteration }}"><img src="{{ $img->url }}" alt=""></button>
        @endforeach
      </div>
    @endif
  </div>
  <div class="col-md-6">
    @if ($product->category)<span class="cat-label">{{ $product->category->name }}</span>@endif
    <h1 class="h2 mt-1">{{ $product->name }}</h1>
    <p class="price fs-3 mb-1">@rupee($product->price)</p>
    <p class="mb-3">
      @if ($product->stock < 1)<span class="stock-out"><i class="bi bi-x-circle"></i> Out of stock</span>
      @elseif ($product->stock <= 5)<span class="stock-low"><i class="bi bi-exclamation-circle"></i> Only {{ $product->stock }} left in stock</span>
      @else<span class="stock-in"><i class="bi bi-check-circle"></i> In stock ({{ $product->stock }} available)</span>@endif
    </p>
    @if ($product->short_description)<p class="lead fs-6">{{ $product->short_description }}</p>@endif

    @if ($product->stock > 0)
      <form method="POST" action="{{ route('cart.add', $product) }}" class="d-flex flex-wrap align-items-end gap-3 my-4">
        @csrf
        <div>
          <label for="quantity" class="form-label small mb-1">Quantity</label>
          <input type="number" id="quantity" name="quantity" class="form-control qty-input @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}" min="1" max="{{ $product->stock }}" required>
          @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-gold btn-lg"><i class="bi bi-bag-plus me-1"></i>Add to cart</button>
      </form>
    @endif

    <div class="panel p-3 small">
      <i class="bi bi-cash-coin me-1"></i>Cash on Delivery available &nbsp;&bull;&nbsp; <i class="bi bi-headset me-1"></i>Need help? Call {{ config('store.phone') }}
    </div>
  </div>
</div>

<section class="mt-5">
  <h2 class="h4">Description</h2>
  <div class="panel p-3" style="max-width:75ch">{!! nl2br(e($product->description ?: $product->short_description)) !!}</div>
</section>

@if ($related->isNotEmpty())
<section class="mt-5">
  <h2 class="h4 mb-3">More from {{ $product->category->name }}</h2>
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
