<!DOCTYPE html>
<html lang="en">
<head>
  @include('partials.head')
  <title>@yield('title', config('store.name').' - '.config('store.tagline'))</title>
  <meta name="description" content="@yield('description', 'Shop everyday essentials online at Taj Traders. Cash on Delivery available.')">
</head>
@php
  $navCategories = \App\Models\Category::active()->orderBy('name')->get();
  $cartCount = auth('web')->check()
      ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth('web')->id()))->sum('quantity')
      : app(\App\Support\GuestCart::class)->count(request());
@endphp
<body class="storefront @hasSection('sticky-purchase') has-sticky-purchase @endif @if (request()->routeIs('home', 'shop.index') && $cartCount > 0) has-mobile-cart-bar @endif">

<div class="topstrip py-1">
  <div class="container d-flex justify-content-between flex-wrap gap-1">
    <span><i class="bi bi-truck me-1"></i>Cash on Delivery on every order</span>
    <span class="d-none d-sm-inline"><i class="bi bi-telephone me-1"></i><a href="tel:{{ preg_replace('/\s+/', '', config('store.phone')) }}">{{ config('store.phone') }}</a></span>
  </div>
</div>

<header class="site-header">
  <div class="container site-header-inner py-3">
    <div class="row align-items-center g-3 site-header-row">
      <div class="col col-lg-3">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ config('store.name') }} home">
          <img src="{{ asset('images/logo.svg') }}" alt="">
          <span><span class="brand-word">Taj Traders</span><span class="brand-sub">Retail &amp; General Store</span></span>
        </a>
      </div>
      <div class="col-auto d-lg-none mobile-header-actions">
        <a class="mobile-header-cart" href="{{ route('cart.index') }}" aria-label="Cart, {{ $cartCount }} items" data-cart-link>
          <i class="bi bi-bag" aria-hidden="true"></i>
          <span class="badge rounded-pill cart-badge mobile-cart-badge" data-cart-count @if (! $cartCount) hidden @endif>{{ $cartCount }}</span>
        </a>
        <button class="mobile-header-menu" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle menu"><i class="bi bi-list" aria-hidden="true"></i></button>
      </div>
      <div class="col-12 col-lg-5 order-lg-2">
        <form class="search-box input-group" action="{{ route('shop.index') }}" method="GET" role="search" data-product-search data-suggestions-url="{{ route('shop.suggestions') }}">
          <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search for products" aria-label="Search products" aria-describedby="search-status" autocomplete="off" maxlength="100">
          <button class="btn btn-gold" aria-label="Search"><i class="bi bi-search"></i></button>
          <div class="search-suggestions" data-search-suggestions hidden></div>
          <span id="search-status" class="visually-hidden" role="status" aria-live="polite" data-search-status></span>
        </form>
      </div>
      <div class="col-12 col-lg-4 order-lg-3">
        <nav class="collapse d-lg-block" id="mainNav" aria-label="Main">
          <ul class="nav justify-content-lg-end align-items-lg-center">
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle {{ request()->routeIs('shop.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Shop</a>
              <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="{{ route('shop.index') }}">All products</a></li>
                @foreach ($navCategories as $c)<li><a class="dropdown-item" href="{{ route('shop.index', ['category' => $c->slug]) }}">{{ $c->name }}</a></li>@endforeach
              </ul>
            </li>
            @auth('web')
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person-circle me-1"></i>{{ \Illuminate\Support\Str::words(auth('web')->user()->name, 1, '') }}</a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li><a class="dropdown-item" href="{{ route('account.dashboard') }}">My account &amp; orders</a></li>
                  <li><a class="dropdown-item" href="{{ route('account.profile') }}">Edit profile</a></li>
                  <li><hr class="dropdown-divider"></li>
                  <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item">Log out</button></form></li>
                </ul>
              </li>
            @else
              <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
              <li class="nav-item"><a class="btn btn-sm btn-outline-taj ms-lg-1" href="{{ route('register') }}">Create account</a></li>
            @endauth
            <li class="nav-item ms-lg-2 d-none d-lg-block">
              <a class="nav-link position-relative" href="{{ route('cart.index') }}" aria-label="Cart, {{ $cartCount }} items" data-cart-link><i class="bi bi-bag fs-5"></i>
                <span class="badge rounded-pill cart-badge position-absolute top-0 start-100 translate-middle-x" style="margin-left:-4px" data-cart-count @if (! $cartCount) hidden @endif>{{ $cartCount }}</span>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </div>
  </div>
</header>

<main>
  @hasSection('hero') @yield('hero') @endif
  <div class="container py-4">
    @include('partials.alerts')
    @yield('content')
  </div>
</main>

@if (request()->routeIs('home', 'shop.index'))
  <a href="{{ route('cart.index') }}" class="mobile-cart-bar" data-mobile-cart-bar data-cart-link aria-label="Cart, {{ $cartCount }} items" @if (! $cartCount) hidden @endif>
    <span class="mobile-cart-bar-info"><i class="bi bi-bag-check" aria-hidden="true"></i><span><strong data-mobile-cart-count>{{ $cartCount }} {{ \Illuminate\Support\Str::plural('item', $cartCount) }}</strong><small>Added to your cart</small></span></span>
    <span class="mobile-cart-bar-action">View cart <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
  </a>
@endif

<footer class="site-footer pt-5">
  <div class="container">
    <div class="row g-4 pb-4">
      <div class="col-lg-4">
        <div class="brand mb-3"><img src="{{ asset('images/logo.svg') }}" alt="" style="height:44px"><span class="brand-word text-white" style="color:#fff">Taj Traders</span></div>
        <p class="mb-0">{{ config('store.tagline') }}. Quality goods at fair prices, with Cash on Delivery across India.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h5>Shop</h5>
        <ul>
          <li><a href="{{ route('shop.index') }}">All products</a></li>
          @foreach ($navCategories->take(4) as $c)<li><a href="{{ route('shop.index', ['category' => $c->slug]) }}">{{ $c->name }}</a></li>@endforeach
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h5>My account</h5>
        <ul>
          <li><a href="{{ route('account.dashboard') }}">Orders &amp; profile</a></li>
          <li><a href="{{ route('cart.index') }}">Cart</a></li>
          <li><a href="{{ route('login') }}">Log in</a></li>
          <li><a href="{{ route('register') }}">Register</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h5>Visit &amp; contact us</h5>
        <ul>
          <li><i class="bi bi-geo-alt me-2"></i>Taj Traders, {{ config('store.address') }}</li>
          <li><i class="bi bi-telephone me-2"></i><a href="tel:{{ preg_replace('/\s+/', '', config('store.phone')) }}">{{ config('store.phone') }}</a></li>
          <li><i class="bi bi-envelope me-2"></i><a href="mailto:{{ config('store.email') }}">{{ config('store.email') }}</a></li>
          <li><i class="bi bi-clock me-2"></i>Customer support: {{ config('store.hours') }}</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom py-3 d-flex flex-wrap justify-content-between gap-2">
      <span>&copy; {{ now()->year }} Taj Traders. All rights reserved.</span>
      <span>All prices are in Indian Rupees (&#8377;) and include applicable taxes.</span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/product-card-cart.js') }}?v={{ @filemtime(public_path('js/product-card-cart.js')) ?: '1' }}" defer></script>
<script src="{{ asset('js/product-search.js') }}?v={{ @filemtime(public_path('js/product-search.js')) ?: '1' }}" defer></script>
@stack('scripts')
</body>
</html>
