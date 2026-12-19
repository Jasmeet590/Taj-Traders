@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('content')
<a href="{{ route('admin.orders.index') }}" class="small">&larr; All orders</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3">
  <div><h1 class="h3 mb-0">Order {{ $order->order_number }}</h1><small class="text-secondary">Placed {{ $order->created_at->format('d M Y, h:i A') }} IST</small></div>
  <span class="badge fs-6 {{ $order->badge_class }}">{{ ucfirst($order->status) }}</span>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="panel mb-4"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Product</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
      <tbody>@foreach ($order->items as $i)<tr><td>{{ $i->product_name }}@unless($i->product)<span class="badge text-bg-light ms-1">product removed</span>@endunless</td><td class="text-end">@rupee($i->price)</td><td class="text-end">{{ $i->quantity }}</td><td class="text-end">@rupee($i->line_total)</td></tr>@endforeach</tbody>
      <tfoot><tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end">@rupee($order->subtotal)</td></tr>
      <tr><td colspan="3" class="text-end">Delivery</td><td class="text-end">@rupee($order->shipping_charge)</td></tr>
      <tr class="fw-bold"><td colspan="3" class="text-end">Total (Cash on Delivery)</td><td class="text-end">@rupee($order->total)</td></tr></tfoot>
    </table></div></div>
    <div class="panel p-3"><h2 class="h6">Customer &amp; delivery</h2>
      <div class="row small">
        <div class="col-md-6"><strong>{{ $order->customer_name }}</strong><br>Mobile: {{ $order->phone }}<br>Email: {{ $order->email }}<br>
          @if ($order->user)Account: <a href="{{ route('admin.customers.show', $order->user) }}">{{ $order->user->email }}</a>@endif</div>
        <div class="col-md-6 mt-3 mt-md-0"><address class="mb-0">{{ $order->address_line }}<br>{{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}</address><span class="text-secondary">Payment: Cash on Delivery</span></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4"><div class="panel p-3">
    <h2 class="h6">Update status</h2>
    @if ($order->is_cancelled)
      <p class="small text-secondary mb-0">This order is cancelled and can no longer be changed.</p>
    @else
      <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf @method('PATCH')
        <label class="visually-hidden" for="status">Order status</label>
        <select id="status" name="status" class="form-select mb-2 @error('status') is-invalid @enderror">
          @foreach (['pending','confirmed','processing','shipped','delivered'] as $s)<option value="{{ $s }}" @selected($order->status===$s)>{{ ucfirst($s) }}</option>@endforeach
        </select>
        @error('status')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
        <button class="btn btn-taj w-100">Update status</button>
      </form>
      @if ($order->status !== 'delivered')
        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="mt-2" onsubmit="return confirm('Cancel this order and return the items to stock?')">@csrf
          <button class="btn btn-outline-danger w-100">Cancel order</button></form>
      @endif
    @endif
  </div></div>
</div>
@endsection
