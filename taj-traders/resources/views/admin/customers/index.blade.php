@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<h1 class="h3 mb-3">Customers</h1>
<form class="row g-2 mb-3" method="GET">
  <div class="col-sm-6 col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, email or mobile" aria-label="Search customers"></div>
  <div class="col-sm-4 col-md-3"><select name="status" class="form-select" aria-label="Status"><option value="">All accounts</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Deactivated</option></select></div>
  <div class="col-auto"><button class="btn btn-taj">Filter</button> <a class="btn btn-link" href="{{ route('admin.customers.index') }}">Reset</a></div>
</form>
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Name</th><th>Contact</th><th>Orders</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>@forelse ($customers as $c)
    <tr><td><strong>{{ $c->name }}</strong></td><td>{{ $c->email }}<div class="small text-secondary">{{ $c->phone }}</div></td><td>{{ $c->orders_count }}</td><td>{{ $c->created_at->format('d M Y') }}</td>
      <td><span class="badge {{ $c->is_active ? 'text-bg-success' : 'text-bg-danger' }}">{{ $c->is_active ? 'Active' : 'Deactivated' }}</span></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-taj" href="{{ route('admin.customers.show', $c) }}">View</a>
        <form class="d-inline" method="POST" action="{{ route('admin.customers.toggle', $c) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $c->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button></form></td></tr>
  @empty<tr><td colspan="6" class="text-center text-secondary py-4">No customers found.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
