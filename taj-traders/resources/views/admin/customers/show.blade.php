@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
<a href="{{ route('admin.customers.index') }}" class="small">&larr; All customers</a>
<div class="row g-4 mt-1">
  <div class="col-lg-4"><div class="panel p-3">
    <h1 class="h4">{{ $customer->name }}</h1>
    <p class="small mb-2">{{ $customer->email }}<br>{{ $customer->phone ?: 'No mobile added' }}<br>Joined {{ $customer->created_at->format('d M Y') }}</p>
    <p class="mb-2"><span class="badge {{ $customer->is_active ? 'text-bg-success' : 'text-bg-danger' }}">{{ $customer->is_active ? 'Active' : 'Deactivated' }}</span></p>
    <p class="small">Total spent (excl. cancelled): <strong>@rupee($spent)</strong></p>
    <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}">@csrf @method('PATCH')
      <button class="btn w-100 {{ $customer->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $customer->is_active ? 'Deactivate account' : 'Activate account' }}</button></form>
  </div></div>
  <div class="col-lg-8"><div class="panel">
    <h2 class="h5 p-3 mb-0 border-bottom">Order history</h2>
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>@forelse ($orders as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td><td>{{ $o->created_at->format('d M Y') }}</td><td>{{ $o->items_count }}</td><td>@rupee($o->total)</td><td><span class="badge {{ $o->badge_class }}">{{ ucfirst($o->status) }}</span></td></tr>
      @empty<tr><td colspan="5" class="text-center text-secondary py-4">This customer has not ordered yet.</td></tr>@endforelse</tbody>
    </table></div>
  </div><div class="mt-3">{{ $orders->links() }}</div></div>
</div>
@endsection
