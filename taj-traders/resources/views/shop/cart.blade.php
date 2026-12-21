@extends('layouts.app')
@section('title', 'Your cart - Taj Traders')

@section('content')
<h1 class="h3 mb-3">Your cart</h1>
@if ($items->isEmpty())
  <div class="panel p-5 text-center">
    <i class="bi bi-bag fs-1 text-secondary"></i>
    <p class="my-2">Your cart is empty.</p>
    <a href="{{ route('shop.index') }}" class="btn btn-taj">Browse products</a>
  </div>
@else
<div class="row g-4">
  <div class="col-lg-8">
    <div class="panel">
      @foreach ($items as $item)
        <div class="p-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
          <div class="d-flex gap-3">
            <img class="cart-img" src="{{ $item->product->image_url }}" alt="">
            <div class="flex-grow-1">
              <a class="fw-semibold text-decoration-none" href="{{ route('shop.show', $item->product) }}">{{ $item->product->name }}</a>
              <div class="small text-secondary">@rupee($item->product->price) each &middot; {{ $item->product->stock }} in stock</div>
              <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <form method="POST" action="{{ route('cart.update', $item->product) }}" class="d-flex gap-2">
                  @csrf @method('PATCH')
                  <label class="visually-hidden" for="q{{ $item->product->id }}">Quantity</label>
                  <input id="q{{ $item->product->id }}" type="number" name="quantity" class="form-control form-control-sm qty-input" value="{{ $item->quantity }}" min="1" max="{{ max($item->product->stock, 1) }}">
                  <button class="btn btn-sm btn-outline-taj">Update</button>
                </form>
                <form method="POST" action="{{ route('cart.remove', $item->product) }}">@csrf @method('DELETE')
                  <button class="btn btn-sm btn-link text-danger">Remove</button></form>
              </div>
            </div>
            <div class="price text-end">@rupee($item->line_total)</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel p-3">
      <h2 class="h5">Order total</h2>
      <div class="d-flex justify-content-between"><span>Subtotal</span><span>@rupee($subtotal)</span></div>
      <div class="d-flex justify-content-between"><span>Delivery</span><span class="text-success">Free</span></div>
      <hr>
      <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span>@rupee($subtotal)</span></div>
      <a href="{{ route('checkout.show') }}" class="btn btn-gold w-100 mt-3">Proceed to checkout</a>
      <a href="{{ route('shop.index') }}" class="btn btn-link w-100 mt-1">Continue shopping</a>
    </div>
  </div>
</div>
@endif
@endsection
