@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<h1 class="h3 mb-3">Dashboard</h1>
<div class="row g-3 mb-4">
  @foreach ([
    ['Total products', $stats['products'], 'bi-box-seam'],
    ['Total customers', $stats['customers'], 'bi-people'],
    ['Total orders', $stats['orders'], 'bi-receipt'],
    ['Pending orders', $stats['pending'], 'bi-hourglass-split'],
    ['Delivered orders', $stats['delivered'], 'bi-check2-circle'],
    ['Total sales', '₹'.number_format($stats['sales'], 2), 'bi-currency-rupee'],
  ] as [$l,$n,$i])
    <div class="col-6 col-xl-4"><div class="panel stat d-flex align-items-center gap-3"><i class="bi {{ $i }} fs-2 text-warning"></i><div><div class="num">{{ $n }}</div><div class="lbl">{{ $l }}</div></div></div></div>
  @endforeach
</div>
<p class="small text-secondary">Total sales counts every order that has not been cancelled.</p>
<section class="panel p-3 p-md-4 mb-4" aria-labelledby="minimum-order-heading">
  <h2 id="minimum-order-heading" class="h5">Minimum order amount</h2>
  <p class="small text-secondary">Orders must reach this amount after discounts. Set to ₹0 to turn off the minimum.</p>
  <form method="POST" action="{{ route('admin.dashboard.minimum-order') }}" class="d-flex flex-wrap align-items-end gap-2">
    @csrf @method('PUT')
    <div><label for="minimum_order_amount" class="form-label">Minimum subtotal (₹)</label><input id="minimum_order_amount" name="minimum_order_amount" type="number" min="0" max="99999999.99" step="0.01" class="form-control @error('minimum_order_amount') is-invalid @enderror" value="{{ old('minimum_order_amount', $storeSetting->minimum_order_amount) }}" required>@error('minimum_order_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <button class="btn btn-taj" type="submit">Save minimum</button>
  </form>
</section>
<div class="row g-4">
  <div class="col-xl-8"><div class="panel">
    <div class="d-flex justify-content-between p-3 border-bottom"><h2 class="h5 mb-0">Recent orders</h2><a href="{{ route('admin.orders.index') }}">View all</a></div>
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>@forelse ($recent as $o)
        <tr><td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a><div class="small text-secondary">{{ $o->created_at->format('d M, h:i A') }}</div></td><td>{{ $o->customer_name }}</td><td>@rupee($o->total)</td><td><span class="badge {{ $o->badge_class }}">{{ ucfirst($o->status) }}</span></td></tr>
      @empty<tr><td colspan="4" class="text-center text-secondary py-4">No orders yet.</td></tr>@endforelse</tbody>
    </table></div>
  </div></div>
  <div class="col-xl-4"><div class="panel p-3">
    <h2 class="h5">Low stock</h2>
    @forelse ($lowStock as $p)<div class="d-flex justify-content-between small py-1"><a href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a><span class="{{ $p->stock ? 'stock-low' : 'stock-out' }}">{{ $p->stock }} left</span></div>
    @empty<p class="text-secondary small mb-0">All products are well stocked.</p>@endforelse
  </div></div>
</div>
@endsection
