@extends('layouts.app')
@section('title', 'Checkout - Taj Traders')

@section('content')
@php $v = fn ($f, $d = '') => old($f, $d); @endphp
<h1 class="h3 mb-3">Checkout</h1>
<form method="POST" action="{{ route('checkout.place') }}" novalidate>
@csrf
<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel p-3 p-md-4">
      <h2 class="h5 mb-3">Delivery details</h2>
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

      <h2 class="h5 mt-4 mb-2">Payment method</h2>
      <div class="form-check border rounded p-3 ps-5">
        <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
        <label class="form-check-label" for="cod"><strong>Cash on Delivery</strong><br><span class="small text-secondary">Pay in cash when your order arrives. This is the only payment method available.</span></label>
      </div>
      @error('payment_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="col-lg-5">
    <div class="panel p-3 p-md-4">
      <h2 class="h5 mb-3">Order summary</h2>
      @foreach ($items as $item)
        <div class="d-flex justify-content-between gap-3 mb-2 small">
          <span>{{ $item->product->name }} &times; {{ $item->quantity }}</span>
          <span class="text-nowrap">@rupee($item->line_total)</span>
        </div>
      @endforeach
      <hr>
      <div class="d-flex justify-content-between"><span>Subtotal</span><span>@rupee($subtotal)</span></div>
      <div class="d-flex justify-content-between"><span>Delivery</span><span class="text-success">Free</span></div>
      <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>Total to pay on delivery</span><span>@rupee($subtotal + $shipping)</span></div>
      <button class="btn btn-gold btn-lg w-100 mt-3">Place order</button>
      <a href="{{ route('cart.index') }}" class="btn btn-link w-100">Back to cart</a>
    </div>
  </div>
</div>
</form>
@endsection
