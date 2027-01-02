@extends('layouts.app')

@section('title', 'Taj Traders - Everyday essentials, delivered to your door')

@section('hero')
<section class="hero">
  <div class="container">
    <div class="home-hero-inner">
      <div class="home-hero-copy">
        <p class="home-hero-eyebrow"><span></span> Welcome to Taj Traders</p>
        <h1>Little things. Big everyday wins.</h1>
        <p class="home-hero-description">Your favourite groceries and everyday essentials, all in one happy place.</p>
        <div class="home-hero-actions">
          <a href="{{ route('shop.index') }}" class="btn btn-gold btn-lg">Shop products <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
          <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Cash on Delivery</span>
        </div>
      </div>
      @if ($shelfProducts->isNotEmpty())
        <div class="home-shelf" data-home-shelf role="region" aria-label="From our shelves" aria-roledescription="carousel">
          <div class="home-shelf-stage">
          @foreach ($shelfProducts as $shelfProduct)
            <a class="home-hero-feature" href="{{ route('shop.show', $shelfProduct) }}" aria-label="View {{ $shelfProduct->name }}" data-shelf-item data-shelf-name="{{ $shelfProduct->name }}" @if (!$loop->first) hidden @endif>
              <div class="home-hero-image"><img src="{{ $shelfProduct->thumbnail_url }}" alt="" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif></div>
              <div class="home-hero-feature-label"><span>From our shelves</span><strong>{{ $shelfProduct->name }}</strong><i class="bi bi-arrow-up-right" aria-hidden="true"></i></div>
            </a>
          @endforeach
          </div>
          @if ($shelfProducts->count() > 1)
            <div class="home-shelf-controls" data-shelf-controls hidden>
              <button type="button" data-shelf-previous aria-label="Previous product"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
              <span aria-hidden="true" data-shelf-count></span>
              <button type="button" data-shelf-next aria-label="Next product"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </div>
            <span class="visually-hidden" aria-live="polite" data-shelf-status></span>
          @endif
        </div>
      @else
        <div class="home-hero-mark" aria-hidden="true"><span>TAJ</span><small>EVERYDAY ESSENTIALS</small></div>
      @endif
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
  const grid = document.querySelector('[data-category-grid]');
  const toggle = document.querySelector('[data-category-toggle]');
  if (!grid || !toggle) return;
  const extra = Array.from(grid.querySelectorAll('[data-category-extra]'));
  if (!extra.length) return;
  let expanded = false;
  const render = () => {
    extra.forEach((tile) => { tile.hidden = !expanded; });
    toggle.setAttribute('aria-expanded', String(expanded));
    toggle.textContent = expanded ? 'Show less' : 'View all';
  };
  toggle.hidden = false;
  toggle.addEventListener('click', () => { expanded = !expanded; render(); });
  render();
})();

(() => {
  const shelf = document.querySelector('[data-home-shelf]');
  if (!shelf) return;
  const items = Array.from(shelf.querySelectorAll('[data-shelf-item]'));
  const controls = shelf.querySelector('[data-shelf-controls]');
  if (items.length < 2 || !controls) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const count = shelf.querySelector('[data-shelf-count]');
  const status = shelf.querySelector('[data-shelf-status]');
  let current = 0;
  let lastMovedAt = Date.now();
  const render = (announce = false) => {
    items.forEach((item, index) => {
      const position = index === current ? 'current'
        : index === (current + 1) % items.length ? 'next'
        : items.length > 2 && index === (current - 1 + items.length) % items.length ? 'previous' : 'hidden';
      item.dataset.position = position;
      item.tabIndex = position === 'current' ? 0 : -1;
      item.setAttribute('aria-hidden', position === 'current' ? 'false' : 'true');
    });
    count.textContent = `${current + 1} / ${items.length}`;
    if (announce) status.textContent = `${items[current].dataset.shelfName}, product ${current + 1} of ${items.length}`;
  };
  const move = (direction) => {
    lastMovedAt = Date.now();
    current = (current + direction + items.length) % items.length;
    render(true);
  };
  render();
  items.forEach((item) => { item.hidden = false; });
  shelf.classList.add('is-ready');
  controls.hidden = false;
  shelf.querySelector('[data-shelf-previous]').addEventListener('click', () => move(-1));
  shelf.querySelector('[data-shelf-next]').addEventListener('click', () => move(1));
  window.setInterval(() => {
    if (Date.now() - lastMovedAt < 5000 || reducedMotion.matches || document.hidden || shelf.matches(':hover') || shelf.contains(document.activeElement)) return;
    current = (current + 1) % items.length;
    lastMovedAt = Date.now();
    render();
  }, 1000);
})();
</script>
@endpush

@section('content')
@php
  $categoryIcons = [
    'groceries' => 'bi-basket2',
    'home-kitchen' => 'bi-house-heart',
    'personal-care' => 'bi-droplet-half',
    'stationery' => 'bi-pencil',
  ];
@endphp

<section class="home-categories" aria-labelledby="categories-heading">
  <div class="category-section-heading">
    <div><p class="home-section-eyebrow">Find what you need</p><h2 id="categories-heading" class="h3 mb-0">Shop by category</h2></div>
    @if ($categories->count() > 8)<button class="category-toggle" type="button" data-category-toggle aria-controls="category-grid" aria-expanded="false" hidden>View all</button>@endif
  </div>
  @if ($categories->isEmpty())
    <p class="text-secondary">Categories will appear here soon.</p>
  @else
    <div id="category-grid" class="category-tiles" data-category-grid>
      @foreach ($categories as $cat)
        <a class="cat-tile cat-tile-{{ $loop->index % 6 }}" href="{{ route('shop.index', ['category' => $cat->slug]) }}" @if ($loop->index >= 8) data-category-extra @endif>
          <span class="cat-tile-icon"><i class="bi {{ $categoryIcons[$cat->slug] ?? 'bi-grid' }}" aria-hidden="true"></i></span>
          <span class="cat-tile-text"><strong>{{ $cat->name }}</strong><small>{{ $cat->products_count }} {{ \Illuminate\Support\Str::plural('product', $cat->products_count) }}</small></span>
        </a>
      @endforeach
    </div>
  @endif
</section>

<section class="home-products" aria-labelledby="featured-heading">
  <div class="home-products-heading">
    <div><p class="home-section-eyebrow">Picked for your basket</p><h2 id="featured-heading" class="h3 mb-0">Everyday favourites</h2></div>
    <a href="{{ route('shop.index') }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
  </div>
  @if ($featured->isEmpty())
    <div class="panel p-4 text-center text-secondary">No products yet. Check back soon.</div>
  @else
    <div class="home-product-rail" role="region" aria-label="Featured products" tabindex="0">
      @foreach ($featured as $product)
        <div class="home-product-rail-item">@include('partials.product-card', ['product' => $product])</div>
      @endforeach
    </div>
  @endif
</section>

@if ($newArrivals->isNotEmpty())
  <section class="home-products" aria-labelledby="new-arrivals-heading">
    <div class="home-products-heading">
      <div><p class="home-section-eyebrow">Recently added</p><h2 id="new-arrivals-heading" class="h3 mb-0">New arrivals</h2></div>
      <a href="{{ route('shop.index', ['sort' => 'latest']) }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="home-product-rail" role="region" aria-label="New arrivals" tabindex="0">
      @foreach ($newArrivals as $product)
        <div class="home-product-rail-item">@include('partials.product-card', ['product' => $product])</div>
      @endforeach
    </div>
  </section>
@endif

@foreach ($categoryRows as $categoryRow)
  @if ($categoryRow['products']->isNotEmpty())
    <section class="home-products" aria-labelledby="category-row-{{ $categoryRow['category']->id }}">
      <div class="home-products-heading">
        <div><p class="home-section-eyebrow">Explore the collection</p><h2 id="category-row-{{ $categoryRow['category']->id }}" class="h3 mb-0">{{ $categoryRow['category']->name }}</h2></div>
        <a href="{{ route('shop.index', ['category' => $categoryRow['category']->slug]) }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
      </div>
      <div class="home-product-rail" role="region" aria-label="{{ $categoryRow['category']->name }} products" tabindex="0">
        @foreach ($categoryRow['products'] as $product)
          <div class="home-product-rail-item">@include('partials.product-card', ['product' => $product])</div>
        @endforeach
      </div>
    </section>
  @endif
@endforeach

<section class="mt-5">
  <div class="row g-3 text-center">
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-cash-coin fs-3 text-warning"></i><h3 class="h6 mt-2">Cash on Delivery</h3><p class="small text-secondary mb-0">Pay only when your order reaches you.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-shield-check fs-3 text-warning"></i><h3 class="h6 mt-2">Quality checked</h3><p class="small text-secondary mb-0">Every item is checked before it ships.</p></div></div>
    <div class="col-md-4"><div class="panel p-3 h-100"><i class="bi bi-headset fs-3 text-warning"></i><h3 class="h6 mt-2">Real support</h3><p class="small text-secondary mb-0">Call or email us, {{ config('store.hours') }}.</p></div></div>
  </div>
</section>
@endsection
