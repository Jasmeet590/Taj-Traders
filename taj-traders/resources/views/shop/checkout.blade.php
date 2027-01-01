@extends('layouts.app')
@section('title', 'Checkout - Taj Traders')

@section('content')
@php $v = fn ($f, $d = '') => old($f, $d); @endphp
<div class="shopping-page checkout-page">
<nav class="shopping-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('cart.index') }}">Cart</a><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Checkout</span></nav>
<div class="shopping-heading"><div><p class="shopping-eyebrow">Almost there</p><h1>Checkout</h1><p>Where should we deliver your order?</p></div></div>
<form method="POST" action="{{ route('checkout.place') }}" novalidate>
@csrf
<div class="row g-4">
  <div class="col-lg-7">
    <div class="shopping-panel checkout-details">
      <div class="checkout-section-heading"><span class="checkout-step">1</span><div><h2>Delivery details</h2><p>Enter the details for your delivery.</p></div></div>
      <div class="row g-3">
        @php
          $fields = [
            ['customer_name', 'Full name', 'text', $address->name ?? $user->name, 'col-12', 'name'],
            ['phone', 'Mobile number', 'tel', $address->phone ?? $user->phone, 'col-md-6', 'tel'],
            ['email', 'Email address', 'email', $user->email, 'col-md-6', 'email'],
          ];
        @endphp
        @foreach ($fields as [$name, $label, $type, $def, $col, $ac])
          <div class="{{ $col }}">
            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $ac }}" value="{{ $v($name, $def) }}" class="form-control @error($name) is-invalid @enderror" required @if ($name === 'phone') inputmode="numeric" maxlength="10" @endif>
            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        @endforeach
        <div class="col-12">
          <label class="form-label" for="address_line">Complete delivery address</label>
          <textarea id="address_line" name="address_line" rows="3" class="form-control @error('address_line') is-invalid @enderror" placeholder="House / flat no., street, area, landmark" required>{{ $v('address_line', $address->address_line ?? '') }}</textarea>
          @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @foreach ([['city', 'City', $address->city ?? '', 'col-md-5'], ['state', 'State', $address->state ?? '', 'col-md-4'], ['pincode', 'PIN code', $address->pincode ?? '', 'col-md-3']] as [$name, $label, $def, $col])
          <div class="{{ $col }}">
            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
            <input id="{{ $name }}" name="{{ $name }}" value="{{ $v($name, $def) }}" class="form-control @error($name) is-invalid @enderror" required @if ($name === 'pincode') inputmode="numeric" maxlength="6" @endif>
            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        @endforeach
      </div>

      <div class="checkout-section-heading checkout-payment-heading"><span class="checkout-step">2</span><div><h2>Payment method</h2><p>Choose how you’ll pay.</p></div></div>
      <div class="form-check checkout-payment-option">
        <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
        <label class="form-check-label" for="cod"><strong>Cash on Delivery</strong><br><span class="small text-secondary">Pay in cash when your order arrives. This is the only payment method available.</span></label>
      </div>
      @error('payment_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="col-lg-5">
    <div class="shopping-panel shopping-summary checkout-summary">
      <p class="shopping-eyebrow">The details</p><h2>Order summary</h2>
      <p class="small text-secondary">If a price changes, we’ll ask you to review your cart before ordering.</p>
      <div class="checkout-summary-items">
      @foreach ($items as $item)
        <div class="checkout-summary-item">
          <img src="{{ $item->product->thumbnail_url }}" alt="" loading="lazy">
          <div><strong>{{ $item->product->name }}</strong><span>Qty {{ $item->quantity }}</span></div>
          <strong class="checkout-item-price">@rupee($item->line_total)</strong>
        </div>
      @endforeach
      </div>
      <div class="shopping-summary-row"><span>Subtotal</span><span>@rupee($subtotal)</span></div>
      <div class="shopping-summary-row"><span>Delivery</span><span class="shopping-free">@if ($shipping > 0) @rupee($shipping) @else Free @endif</span></div>
      <div class="shopping-summary-total"><span>Total</span><strong>@rupee($subtotal + $shipping)</strong></div>
      <p class="shopping-payment-note"><i class="bi bi-cash-coin" aria-hidden="true"></i> Pay on delivery</p>
      <button class="btn btn-gold shopping-primary">Place order <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      <a href="{{ route('cart.index') }}" class="shopping-back-link">Back to cart</a>
    </div>
  </div>
</div>
</form>
</div>
@endsection
