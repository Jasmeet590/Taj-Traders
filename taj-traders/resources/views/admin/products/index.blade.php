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
@if ($errors->any())
  <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
  <tbody>@forelse ($products as $p)
    <tr>
      <td><div class="d-flex align-items-center gap-2"><img class="cart-img" style="width:48px;height:48px" src="{{ $p->image_url }}" alt=""><div><strong>{{ $p->name }}</strong>@if($p->is_featured)<span class="badge text-bg-warning ms-1">Featured</span>@endif</div></div></td>
      <td>
        <form method="POST" action="{{ route('admin.products.category', $p) }}" data-category-form style="min-width:180px">
          @csrf @method('PATCH')
          <select name="category_id" class="form-select form-select-sm" aria-label="Category for {{ $p->name }}">
            <option value="">No category</option>
            @foreach ($categories as $category)
              <option value="{{ $category->id }}" @selected($p->category_id == $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
            @endforeach
          </select>
          <noscript><button type="submit" class="btn btn-sm btn-outline-taj mt-1">Save category</button></noscript>
          <small class="d-block mt-1" data-category-status role="status" aria-live="polite"></small>
        </form>
        <small class="text-danger" data-category-warning @if (! $p->category || $p->category->is_active) hidden @endif>Hidden from store: category is inactive.</small>
      </td>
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

@push('scripts')
<script>
document.querySelectorAll('[data-category-form]').forEach((form) => {
  const select = form.querySelector('select[name="category_id"]');
  const status = form.querySelector('[data-category-status]');
  const warning = form.parentElement.querySelector('[data-category-warning]');
  let savedValue = select.value;

  select.addEventListener('change', async () => {
    select.disabled = true;
    status.className = 'd-block mt-1 text-secondary';
    status.textContent = 'Saving…';
    const data = new FormData(form);
    data.set('category_id', select.value);
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: data,
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'Could not save the category.');
      savedValue = select.value;
      warning.hidden = result.category_active !== false;
      status.className = 'd-block mt-1 text-success';
      status.textContent = result.message;
    } catch (error) {
      select.value = savedValue;
      status.className = 'd-block mt-1 text-danger';
      status.textContent = 'Could not save the category. Please try again.';
    } finally {
      select.disabled = false;
    }
  });
});
</script>
@endpush
