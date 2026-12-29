<div class="product-card">
  <a class="thumb" href="{{ route('shop.show', $product) }}" tabindex="-1" aria-hidden="true">
    <img src="{{ $product->thumbnail_url }}" alt="" loading="lazy" decoding="async">
  </a>
  <div class="body">
    @if ($product->category)<span class="cat-label">{{ $product->category->name }}</span>@endif
    <h3><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h3>
    @if ($product->short_description)<p class="small text-secondary mb-1">{{ \Illuminate\Support\Str::limit($product->short_description, 70) }}</p>@endif
    <div class="mt-auto">
      <div class="d-flex justify-content-between align-items-end mb-2">
        <span class="price">@rupee($product->price)</span>
        @if ($product->stock < 1)<span class="stock-out">Out of stock</span>
        @elseif ($product->stock <= 5)<span class="stock-low">Only {{ $product->stock }} left</span>
        @else<span class="stock-in">In stock</span>@endif
      </div>
      @if ($product->stock > 0)
        @php $cardQuantity = (int) ($cardCartQuantities[$product->id] ?? 0); @endphp
        <div class="card-cart" data-product-id="{{ $product->id }}" data-quantity="{{ $cardQuantity }}" data-max="{{ min($product->stock, 100) }}" data-add-url="{{ route('cart.add', $product) }}" data-update-url="{{ route('cart.update', $product) }}" data-remove-url="{{ route('cart.remove', $product) }}">
          <form method="POST" action="{{ route('cart.add', $product) }}" class="card-cart-add" @if ($cardQuantity > 0) hidden @endif>@csrf<input type="hidden" name="quantity" value="1">
            <button class="btn btn-taj btn-sm w-100"><i class="bi bi-bag-plus me-1"></i>Add to cart</button>
          </form>
          <div class="card-cart-controls" @if ($cardQuantity < 1) hidden @endif>
            <div class="d-flex align-items-center justify-content-between gap-2">
              <button type="button" class="btn btn-outline-taj btn-sm card-cart-minus" aria-label="Decrease quantity of {{ $product->name }}">−</button>
              <span class="card-cart-quantity fw-semibold" aria-live="polite">{{ $cardQuantity }}</span>
              <button type="button" class="btn btn-outline-taj btn-sm card-cart-plus" aria-label="Increase quantity of {{ $product->name }}" @disabled($cardQuantity >= min($product->stock, 100))>+</button>
            </div>
          </div>
          <div class="card-cart-status small text-danger mt-1" role="status" aria-live="polite"></div>
        </div>
      @else
        <button class="btn btn-outline-secondary btn-sm w-100" disabled>Out of stock</button>
      @endif
    </div>
  </div>
</div>
