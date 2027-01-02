@extends('layouts.app')
@section('title', 'Your cart - Taj Traders')

@section('content')
<div class="shopping-page">
  <nav class="shopping-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('shop.index') }}">Shop</a><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Cart</span></nav>
  <div class="shopping-heading"><div><p class="shopping-eyebrow">Your shopping bag</p><h1>Your cart</h1><p>Review your items before checkout.</p></div>
    @if ($items->isNotEmpty())<span class="shopping-count">{{ $items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $items->sum('quantity')) }}</span>@endif
  </div>
  @if ($items->isEmpty())
    <div class="shopping-empty"><span class="shopping-empty-icon"><i class="bi bi-bag" aria-hidden="true"></i></span><h2>Your cart is empty</h2><p>Explore the store and find something for your day.</p><a href="{{ route('shop.index') }}" class="btn btn-taj">Browse products <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a></div>
  @else
    <div class="row g-4 align-items-start">
      <div class="col-lg-8">
        <div class="shopping-panel shopping-items">
          <div class="shopping-panel-heading"><h2>Items in your cart</h2><a href="{{ route('shop.index') }}">Continue shopping</a></div>
          @foreach ($items as $item)
            <article class="shopping-item">
              <a class="shopping-item-image" href="{{ route('shop.show', $item->product) }}" aria-label="View {{ $item->product->name }}"><img src="{{ $item->product->thumbnail_url }}" alt="" loading="lazy"></a>
              <div class="shopping-item-info">
                <a class="shopping-item-name" href="{{ route('shop.show', $item->product) }}">{{ $item->product->name }}</a>
                <p class="shopping-item-unit">@rupee($item->product->effective_price) each @if ($item->product->on_sale)<span class="visually-hidden">Regular price </span><del>@rupee($item->product->price)</del> <span class="sale-tag">Sale</span>@endif</p>
                @if ($item->product->stock < $item->quantity)<p class="shopping-item-stock">Only {{ $item->product->stock }} currently available</p>@endif
                <div class="shopping-item-actions">
                  <div class="shopping-stepper" role="group" aria-label="Quantity of {{ $item->product->name }}">
                    <form method="POST" action="{{ $item->quantity <= 1 ? route('cart.remove', $item->product) : route('cart.update', $item->product) }}">@csrf @method($item->quantity <= 1 ? 'DELETE' : 'PATCH')
                      @if ($item->quantity > 1)<input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">@endif
                      <button type="submit" aria-label="{{ $item->quantity <= 1 ? 'Remove' : 'Decrease quantity of' }} {{ $item->product->name }}">−</button>
                    </form>
                    <span aria-label="Quantity">{{ $item->quantity }}</span>
                    <form method="POST" action="{{ route('cart.update', $item->product) }}">@csrf @method('PATCH')<input type="hidden" name="quantity" value="{{ min($item->quantity + 1, 100) }}">
                      <button type="submit" aria-label="Increase quantity of {{ $item->product->name }}" @disabled($item->quantity >= min($item->product->stock, 100))>+</button>
                    </form>
                  </div>
                  <form method="POST" action="{{ route('cart.remove', $item->product) }}">@csrf @method('DELETE')<button class="shopping-remove" type="submit">Remove</button></form>
                </div>
              </div>
              <div class="shopping-item-total">@rupee($item->line_total)</div>
            </article>
          @endforeach
        </div>
      </div>
      <div class="col-lg-4">
        <aside class="shopping-panel shopping-summary" aria-label="Order summary">
          <p class="shopping-eyebrow">The details</p><h2>Order summary</h2>
          <div class="shopping-summary-row"><span>Subtotal</span><span>@rupee($subtotal)</span></div>
          <div class="shopping-summary-row"><span>Delivery</span><span class="shopping-free">Free</span></div>
          <div class="shopping-summary-total"><span>Total</span><strong>@rupee($subtotal)</strong></div>
          <p class="shopping-payment-note"><i class="bi bi-cash-coin" aria-hidden="true"></i> Cash on Delivery</p>
          @if ($remaining > 0)
            <p class="alert alert-warning small">Minimum order: @rupee($minimumOrder). Add @rupee($remaining) more to continue.</p>
            <button type="button" class="btn btn-gold shopping-primary" disabled>Proceed to checkout</button>
          @else
            <a href="{{ route('checkout.show') }}" class="btn btn-gold shopping-primary">Proceed to checkout <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          @endif
          <a href="{{ route('shop.index') }}" class="shopping-back-link">Continue shopping</a>
        </aside>
      </div>
    </div>
  @endif
</div>
@endsection
