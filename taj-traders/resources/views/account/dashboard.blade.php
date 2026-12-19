@extends('layouts.app')
@section('title', 'My account - Taj Traders')
@section('content')
<h1 class="h3 mb-3">My account</h1>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="panel p-3 mb-3">
      <h2 class="h5">Profile</h2>
      <dl class="mb-3 small">
        <dt class="text-secondary fw-normal">Name</dt><dd>{{ $user->name }}</dd>
        <dt class="text-secondary fw-normal">Email</dt><dd>{{ $user->email }}</dd>
        <dt class="text-secondary fw-normal">Mobile</dt><dd>{{ $user->phone ?: 'Not added' }}</dd>
        <dt class="text-secondary fw-normal">Member since</dt><dd class="mb-0">{{ $user->created_at->format('d M Y') }}</dd>
      </dl>
      <a href="{{ route('account.profile') }}" class="btn btn-outline-taj btn-sm">Edit profile</a>
    </div>
    <div class="row g-2 text-center">
      <div class="col-4"><div class="panel p-2"><div class="price">{{ $stats['total'] }}</div><small class="text-secondary">Orders</small></div></div>
      <div class="col-4"><div class="panel p-2"><div class="price">{{ $stats['open'] }}</div><small class="text-secondary">In progress</small></div></div>
      <div class="col-4"><div class="panel p-2"><div class="price">{{ $stats['delivered'] }}</div><small class="text-secondary">Delivered</small></div></div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="panel">
      <h2 class="h5 p-3 mb-0 border-bottom">Order history</h2>
      @if ($orders->isEmpty())
        <p class="p-4 text-center text-secondary mb-0">You have not placed any orders yet. <a href="{{ route('shop.index') }}">Start shopping</a></p>
      @else
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($orders as $o)
              <tr>
                <td class="fw-semibold">{{ $o->order_number }}</td>
                <td class="text-nowrap">{{ $o->created_at->format('d M Y, h:i A') }}</td>
                <td>{{ $o->items_count }}</td>
                <td>@rupee($o->total)</td>
                <td><span class="badge {{ $o->badge_class }}">{{ ucfirst($o->status) }}</span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-taj" href="{{ route('orders.show', $o) }}">Details</a></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        <div class="p-3">{{ $orders->links() }}</div>
      @endif
    </div>
  </div>
</div>
@endsection
