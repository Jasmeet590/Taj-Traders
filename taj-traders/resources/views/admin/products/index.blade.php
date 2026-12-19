@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Products</h1>
  <a href="{{ route('admin.products.create') }}" class="btn btn-gold"><i class="bi bi-plus-lg me-1"></i>Add product</a>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-sm-6 col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name" aria-label="Search products"></div>
  <div class="col-sm-4 col-md-3"><select name="status" class="form-select" aria-label="Status">
    <option value="">All statuses</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Inactive</option></select></div>
  <div class="col-auto"><button class="btn btn-taj">Filter</button> <a class="btn btn-link" href="{{ route('admin.products.index') }}">Reset</a></div>
</form>
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>@forelse ($products as $p)
    <tr>
      <td><div class="d-flex align-items-center gap-2"><img class="cart-img" style="width:48px;height:48px" src="{{ $p->image_url }}" alt=""><div><strong>{{ $p->name }}</strong>@if($p->is_featured)<span class="badge text-bg-warning ms-1">Featured</span>@endif</div></div></td>
      <td>{{ $p->category->name ?? '—' }}</td>
      <td>@rupee($p->price)</td>
      <td><span class="{{ $p->stock == 0 ? 'stock-out' : ($p->stock <= 5 ? 'stock-low' : '') }}">{{ $p->stock }}</span></td>
      <td><span class="badge {{ $p->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-taj" href="{{ route('admin.products.edit', $p) }}">Edit</a>
        <form class="d-inline" method="POST" action="{{ route('admin.products.destroy', $p) }}" onsubmit="return confirm('Delete {{ e(addslashes($p->name)) }}? This cannot be undone.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
      </td>
    </tr>
  @empty<tr><td colspan="6" class="text-center text-secondary py-4">No products found.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
