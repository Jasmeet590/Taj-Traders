<!DOCTYPE html>
<html lang="en">
<head>
  @include('partials.head')
  <title>@yield('title', 'Dashboard') - Taj Traders Admin</title>
  <meta name="robots" content="noindex,nofollow">
</head>
<body class="admin-body">
<div class="d-lg-flex">
  <aside class="admin-side p-3">
    <a href="{{ route('admin.dashboard') }}" class="brand mb-4"><img src="{{ asset('images/logo.svg') }}" alt=""><span><span class="brand-word" style="color:#fff">Taj Traders</span><span class="brand-sub" style="color:#aab0d0">Admin panel</span></span></a>
    <nav class="nav flex-column gap-1" aria-label="Admin">
      @php $items = [
        ['admin.dashboard','bi-speedometer2','Dashboard','admin.dashboard'],
        ['admin.products.index','bi-box-seam','Products','admin.products.*'],
        ['admin.categories.index','bi-tags','Categories','admin.categories.*'],
        ['admin.discounts.index','bi-percent','Discounts','admin.discounts.*'],
        ['admin.orders.index','bi-receipt','Orders','admin.orders.*'],
        ['admin.customers.index','bi-people','Customers','admin.customers.*'],
        ['admin.profile','bi-person-gear','My profile','admin.profile*'],
      ]; @endphp
      @foreach ($items as [$route,$icon,$label,$pattern])
        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}"><i class="bi {{ $icon }} me-2"></i>{{ $label }}</a>
      @endforeach
      <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2"></i>View store</a>
    </nav>
    <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">@csrf
      <button class="btn btn-outline-light btn-sm w-100"><i class="bi bi-box-arrow-left me-1"></i>Log out ({{ auth('admin')->user()->name }})</button></form>
  </aside>
  <main class="flex-grow-1 p-3 p-md-4" style="min-width:0">
    @include('partials.alerts')
    @yield('content')
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
