@extends('layouts.app')

@section('title', 'Taj Traders - Everyday essentials, delivered to your door')

@section('hero')
<section class="hero">
  <div class="container py-5">
    <div class="row align-items-center py-lg-4">
      <div class="col-lg-7">
        <h1 class="mb-3">Everyday essentials from Taj Traders</h1>
        <p class="mb-4">Groceries, home goods and more at honest prices. Order online and pay in cash when it arrives at your door.</p>
        <div class="d-flex flex-wrap gap-2">
          <a href="{{ route('shop.index') }}" class="btn btn-gold btn-lg">Shop all products</a>
          @guest('web')<a href="{{ route('register') }}" class="btn btn-outline-light btn-lg">Create an account</a>@endguest
        </div>
      </div>
      <div class="col-lg-5"><div class="hero-arches" aria-hidden="true"><span></span><span></span><span></span></div></div>
    </div>
  </div>
</section>
@endsection

@section('content')
@php $icons = ['bi-basket2','bi-house-heart','bi-droplet-half','bi-pencil','bi-box-seam','bi-gem','bi-phone','bi-bag-heart']; @endphp

<section class="mb-5">
  <h2 class="h3 mb-3">Shop by category</h2>
  @if ($categories->isEmpty())
    <p class="text-secondary">Categories will appear here soon.</p>
  @else
    <div class="row g-3">
      @foreach ($categories as $cat)
        <div class="col-6 col-md-4 col-lg-3">
          <a class="cat-tile" href="{{ route('shop.index', ['category' => $cat->slug]) }}">
            <i class="bi {{ $icons[$loop->index % count($icons)] }}"></i>
            <strong>{{ $cat->name }}</strong>
            <small>{{ $cat->products_count }} {{ \Illuminate\Support\Str::plural('product', $cat->products_count) }}</small>
          </a>
        </div>
      @endforeach
    </div>
  @endif
</section>

<section>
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

<section class="mt-5">
  <div class="row g-3 text-center">
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-cash-coin fs-3 text-warning"></i><h3 class="h6 mt-2">Cash on Delivery</h3><p class="small text-secondary mb-0">Pay only when your order reaches you.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-shield-check fs-3 text-warning"></i><h3 class="h6 mt-2">Quality checked</h3><p class="small text-secondary mb-0">Every item is checked before it ships.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-headset fs-3 text-warning"></i><h3 class="h6 mt-2">Real support</h3><p class="small text-secondary mb-0">Call or email us, {{ config('store.hours') }}.</p></div></div>
  </div>
</section>
@endsection
