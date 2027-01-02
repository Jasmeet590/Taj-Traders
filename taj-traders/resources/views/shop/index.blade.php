@extends('layouts.app')
@section('title', ($currentCategory ? $currentCategory->name : 'All products').' - Taj Traders')

@section('content')
<div class="row g-4">
  <aside class="col-lg-3">
    <div class="panel p-3 shop-categories">
      <h2 class="h6 mb-2">Categories</h2>
      <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action {{ ! $currentCategory ? 'active' : '' }}" href="{{ route('shop.index', array_filter(['search' => $search])) }}">All products</a>
        @foreach ($categories as $c)
          <a class="list-group-item list-group-item-action {{ $currentCategory && $currentCategory->id === $c->id ? 'active' : '' }}" href="{{ route('shop.index', array_filter(['category' => $c->slug, 'search' => $search])) }}">{{ $c->name }}</a>
        @endforeach
      </div>
    </div>
  </aside>
  <section class="col-lg-9">
    <div class="shop-heading d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h3 mb-0">{{ $currentCategory->name ?? 'All products' }}</h1>
        <small class="text-secondary">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}@if ($search) for &ldquo;{{ $search }}&rdquo;@endif</small>
      </div>
      <form method="GET" class="d-flex gap-2">
        @if ($search)<input type="hidden" name="search" value="{{ $search }}">@endif
        @if ($currentCategory)<input type="hidden" name="category" value="{{ $currentCategory->slug }}">@endif
        <label class="visually-hidden" for="sort">Sort by</label>
        <select id="sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
          @foreach (['latest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name'] as $k => $v)
            <option value="{{ $k }}" @selected(request('sort', 'latest') === $k)>{{ $v }}</option>
          @endforeach
        </select>
      </form>
    </div>

    @if ($products->isEmpty())
      <div class="panel p-5 text-center">
        <p class="mb-2">No products match your search.</p>
        <a href="{{ route('shop.index') }}" class="btn btn-outline-taj btn-sm">Clear filters</a>
      </div>
    @else
      <div class="row g-3">
        @foreach ($products as $product)
          <div class="col-6 col-md-4">@include('partials.product-card', ['product' => $product])</div>
        @endforeach
      </div>
      <div class="mt-4">{{ $products->links() }}</div>
    @endif
  </section>
</div>
@endsection
