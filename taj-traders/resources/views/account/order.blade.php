@extends('layouts.app')
@section('title', 'Order '.$order->order_number.' - Taj Traders')
@section('content')
<a href="{{ route('account.dashboard') }}" class="small">&larr; Back to my orders</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3">
  <div><h1 class="h3 mb-0">Order {{ $order->order_number }}</h1><small class="text-secondary">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</small></div>
  <span class="badge fs-6 {{ $order->badge_class }}">{{ ucfirst($order->status) }}</span>
</div>

@include('partials.order-progress', ['order' => $order])

<div class="row g-4 mt-1">
  <div class="col-lg-8">
    <div class="panel">
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Product</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
        <tbody>@foreach ($order->items as $i)
          <tr><td>{{ $i->product_name }}</td><td class="text-end">@rupee($i->price)</td><td class="text-end">{{ $i->quantity }}</td><td class="text-end">@rupee($i->line_total)</td></tr>
        @endforeach</tbody>
        <tfoot>
          <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end">@rupee($order->subtotal)</td></tr>
          <tr><td colspan="3" class="text-end">Delivery</td><td class="text-end">@rupee($order->shipping_charge)</td></tr>
          <tr class="fw-bold"><td colspan="3" class="text-end">Total (Cash on Delivery)</td><td class="text-end">@rupee($order->total)</td></tr>
        </tfoot>
      </table></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel p-3 mb-3">
      <h2 class="h6">Delivery address</h2>
      <address class="small mb-0">{{ $order->customer_name }}<br>{{ $order->address_line }}<br>{{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}<br>Mobile: {{ $order->phone }}<br>{{ $order->email }}</address>
    </div>
    @if ($order->status === 'pending')
      <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">@csrf
        <button class="btn btn-outline-danger w-100">Cancel order</button></form>
    @endif
  </div>
</div>
@endsection
