@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<h1 class="h3 mb-3">Orders</h1>
<form class="row g-2 align-items-end mb-3" method="GET">
  <div class="col-md-3"><label class="form-label small mb-1" for="search">Search</label><input id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Order no., name or mobile"></div>
  <div class="col-md-2"><label class="form-label small mb-1" for="status">Status</label><select id="status" name="status" class="form-select"><option value="">All</option>
    @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
  <div class="col-md-2"><label class="form-label small mb-1" for="from">From date</label><input id="from" type="date" name="from" value="{{ request('from') }}" class="form-control @error('from') is-invalid @enderror"></div>
  <div class="col-md-2"><label class="form-label small mb-1" for="to">To date</label><input id="to" type="date" name="to" value="{{ request('to') }}" class="form-control @error('to') is-invalid @enderror">@error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="col-auto"><button class="btn btn-taj">Filter</button> <a href="{{ route('admin.orders.index') }}" class="btn btn-link">Reset</a></div>
</form>
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
  <tbody>@forelse ($orders as $o)
    <tr><td class="fw-semibold">{{ $o->order_number }}</td><td>{{ $o->customer_name }}<div class="small text-secondary">{{ $o->phone }}</div></td>
      <td class="text-nowrap">{{ $o->created_at->format('d M Y, h:i A') }}</td><td>{{ $o->items_count }}</td><td>@rupee($o->total)</td>
      <td><span class="badge {{ $o->badge_class }}">{{ ucfirst($o->status) }}</span></td>
      <td class="text-end"><a class="btn btn-sm btn-outline-taj" href="{{ route('admin.orders.show', $o) }}">View</a></td></tr>
  @empty<tr><td colspan="7" class="text-center text-secondary py-4">No orders match these filters.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
