@extends('layouts.app')

@section('title', 'Taj Traders - Everyday essentials, delivered to your door')

@section('hero')
@php $heroProduct = $featured->first(fn ($product) => $product->images->isNotEmpty()); @endphp
<section class="hero">
  <div class="container">
    <div class="home-hero-inner">
      <div class="home-hero-copy">
        <p class="home-hero-eyebrow"><span></span> Your everyday store</p>
        <h1>Good things for everyday living.</h1>
        <p class="home-hero-description">Discover groceries, home essentials and more, all in one place.</p>
        <div class="home-hero-actions">
          <a href="{{ route('shop.index') }}" class="btn btn-gold btn-lg">Shop products <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
          <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Cash on Delivery</span>
        </div>
      </div>
      @if ($heroProduct)
        <a class="home-hero-feature" href="{{ route('shop.show', $heroProduct) }}" aria-label="View {{ $heroProduct->name }}">
          <div class="home-hero-image"><img src="{{ $heroProduct->thumbnail_url }}" alt="" fetchpriority="high"></div>
          <div class="home-hero-feature-label"><span>From our shelves</span><strong>{{ $heroProduct->name }}</strong><i class="bi bi-arrow-up-right" aria-hidden="true"></i></div>
        </a>
      @else
        <div class="home-hero-mark" aria-hidden="true"><span>TAJ</span><small>EVERYDAY ESSENTIALS</small></div>
      @endif
    </div>
  </div>
</section>
@endsection

@section('content')
@php
  $categoryIcons = [
    'groceries' => 'bi-basket2',
    'home-kitchen' => 'bi-house-heart',
    'personal-care' => 'bi-droplet-half',
    'stationery' => 'bi-pencil',
  ];
@endphp

<section class="mb-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <h2 class="h3 mb-0">Featured products</h2>
    <a href="{{ route('shop.index') }}">View all</a>
  </div>
  @if ($featured->isEmpty())
    <div class="panel p-4 text-center text-secondary">No products yet. Check back soon.</div>
  @else
    <div class="row g-3">
      @foreach ($featured as $product)
        <div class="col-6 col-md-4 col-lg-3">@include('partials.product-card', ['product' => $product])</div>
      @endforeach
    </div>
  @endif
</section>

<section aria-labelledby="categories-heading">
  <div class="category-section-heading">
    <h2 id="categories-heading" class="h3 mb-0">Shop by category</h2>
    @if ($categories->count() > 2)<span class="category-swipe-hint">Swipe to explore <i class="bi bi-arrow-right" aria-hidden="true"></i></span>@endif
  </div>
  @if ($categories->isEmpty())
    <p class="text-secondary">Categories will appear here soon.</p>
  @else
    <div class="category-tiles" role="region" aria-label="Product categories" tabindex="0">
      @foreach ($categories as $cat)
        <a class="cat-tile" href="{{ route('shop.index', ['category' => $cat->slug]) }}">
          <span class="cat-tile-icon"><i class="bi {{ $categoryIcons[$cat->slug] ?? 'bi-grid' }}" aria-hidden="true"></i></span>
          <span class="cat-tile-text"><strong>{{ $cat->name }}</strong><small>{{ $cat->products_count }} {{ \Illuminate\Support\Str::plural('product', $cat->products_count) }}</small></span>
          <i class="bi bi-arrow-up-right cat-tile-arrow" aria-hidden="true"></i>
        </a>
      @endforeach
    </div>
  @endif
</section>

<section class="mt-5">
  <div class="row g-3 text-center">
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-cash-coin fs-3 text-warning"></i><h3 class="h6 mt-2">Cash on Delivery</h3><p class="small text-secondary mb-0">Pay only when your order reaches you.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-shield-check fs-3 text-warning"></i><h3 class="h6 mt-2">Quality checked</h3><p class="small text-secondary mb-0">Every item is checked before it ships.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-headset fs-3 text-warning"></i><h3 class="h6 mt-2">Real support</h3><p class="small text-secondary mb-0">Call or email us, {{ config('store.hours') }}.</p></div></div>
  </div>
</section>
@endsection
