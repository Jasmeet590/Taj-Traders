<div class="product-card">
  <a class="thumb" href="{{ route('shop.show', $product) }}" tabindex="-1" aria-hidden="true">
    <img src="{{ $product->thumbnail_url }}" alt="" loading="lazy" decoding="async">
    @if ($product->discount_label)<span class="discount-badge">{{ $product->discount_label }}</span>@endif
    @if ($product->stock < 1)<span class="product-card-badge product-card-badge-out">Out of stock</span>
    @elseif ($product->stock <= 5)<span class="product-card-badge">Only {{ $product->stock }} left</span>@endif
  </a>
  <div class="body">
    @if ($product->stock > 0 && $product->stock <= 5)<span class="visually-hidden">Only {{ $product->stock }} left in stock</span>@endif
    @if ($product->category)<span class="cat-label">{{ $product->category->name }}</span>@endif
    <h3><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h3>
    @if ($product->short_description)<p class="product-card-description">{{ \Illuminate\Support\Str::limit($product->short_description, 55) }}</p>@endif
    <div class="product-card-purchase mt-auto">
      <div class="product-card-price">
        @if ($product->on_sale)<span class="visually-hidden">Sale price </span>@endif<span class="price">@rupee($product->effective_price)</span>
        @if ($product->on_sale)<span class="visually-hidden"> Regular price </span><del class="sale-original">@rupee($product->price)</del><span class="visually-hidden"> {{ $product->discount_label }}</span>@endif
      </div>
      @if ($product->stock > 0)
        @php $cardQuantity = (int) ($cardCartQuantities[$product->id] ?? 0); @endphp
        <div class="card-cart" data-product-id="{{ $product->id }}" data-quantity="{{ $cardQuantity }}" data-max="{{ min($product->stock, 100) }}" data-add-url="{{ route('cart.add', $product) }}" data-update-url="{{ route('cart.update', $product) }}" data-remove-url="{{ route('cart.remove', $product) }}">
          <form method="POST" action="{{ route('cart.add', $product) }}" class="card-cart-add" @if ($cardQuantity > 0) hidden @endif>@csrf<input type="hidden" name="quantity" value="1">
            <button class="btn btn-taj btn-sm w-100 product-card-add" aria-label="Add {{ $product->name }} to cart"><span>Add</span><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
          </form>
          <div class="card-cart-controls" @if ($cardQuantity < 1) hidden @endif>
            <div class="product-card-stepper" role="group" aria-label="Quantity of {{ $product->name }} in cart">
              <button type="button" class="card-cart-minus" aria-label="Decrease quantity of {{ $product->name }}">−</button>
              <span class="card-cart-quantity" aria-live="polite">{{ $cardQuantity }}</span>
              <button type="button" class="card-cart-plus" aria-label="Increase quantity of {{ $product->name }}" @disabled($cardQuantity >= min($product->stock, 100))>+</button>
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
