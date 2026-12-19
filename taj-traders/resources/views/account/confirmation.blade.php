@extends('layouts.app')
@section('title', 'Order placed - Taj Traders')
@section('content')
<div class="panel p-4 p-md-5 text-center mx-auto" style="max-width:720px">
  <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
  <h1 class="h2 mt-2">Thank you, your order is placed</h1>
  <p class="text-secondary">Order number <strong class="text-dark">{{ $order->order_number }}</strong>. We will confirm it shortly. Keep <strong>@rupee($order->total)</strong> ready in cash when it arrives.</p>
  <div class="text-start panel p-3 my-4">
    @foreach ($order->items as $i)<div class="d-flex justify-content-between small mb-1"><span>{{ $i->product_name }} &times; {{ $i->quantity }}</span><span>@rupee($i->line_total)</span></div>@endforeach
    <hr class="my-2"><div class="d-flex justify-content-between fw-bold"><span>Total (Cash on Delivery)</span><span>@rupee($order->total)</span></div>
  </div>
  <p class="small text-start"><strong>Delivering to:</strong> {{ $order->customer_name }}, {{ $order->address_line }}, {{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}. Mobile: {{ $order->phone }}</p>
  <div class="d-flex flex-wrap gap-2 justify-content-center">
    <a href="{{ route('orders.show', $order) }}" class="btn btn-taj">View order</a>
    <a href="{{ route('shop.index') }}" class="btn btn-outline-taj">Continue shopping</a>
  </div>
</div>
@endsection
