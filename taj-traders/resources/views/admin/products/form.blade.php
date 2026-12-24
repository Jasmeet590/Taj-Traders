@extends('layouts.admin')
@php $editing = $product->exists; @endphp
@section('title', $editing ? 'Edit product' : 'Add product')
@section('content')
<h1 class="h3 mb-3">{{ $editing ? 'Edit product' : 'Add product' }}</h1>
@if ($errors->any())
  <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
@csrf @if ($editing) @method('PUT') @endif
<div class="row g-4">
  <div class="col-lg-8"><div class="panel p-3 p-md-4">
    <div class="mb-3"><label class="form-label" for="name">Product name</label>
      <input id="name" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
    <div class="mb-3"><label class="form-label" for="short_description">Short description</label>
      <input id="short_description" name="short_description" maxlength="255" value="{{ old('short_description', $product->short_description) }}" class="form-control @error('short_description') is-invalid @enderror"></div>
    <div class="mb-3"><label class="form-label" for="description">Full description</label>
      <textarea id="description" name="description" rows="6" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea></div>
    <div class="mb-3"><label class="form-label" for="images">Product images <span class="text-secondary small">(JPG, PNG, WebP or HEIC/HEIF, max 8. Large images are compressed automatically before upload and saved as WebP.)</span></label>
      <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif" multiple class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"></div>
    <div class="mb-3">
      <button id="generate-product-details" type="button" class="btn btn-outline-taj"><i class="bi bi-stars me-1"></i>Generate details from first photo</button>
      <div class="form-text">Select a product photo above first. AI suggestions will fill the text fields for you to review; price and stock stay manual.</div>
      <div id="ai-product-status" class="small mt-2" role="status" aria-live="polite"></div>
    </div>
    @if ($editing && $product->images->isNotEmpty())
      <div class="d-flex flex-wrap gap-3">
        @foreach ($product->images as $img)
          <label class="text-center small"><img src="{{ $img->url }}" alt="" class="cart-img" style="width:88px;height:88px"><span class="d-block"><input type="checkbox" name="remove_images[]" value="{{ $img->id }}" class="form-check-input"> Remove</span></label>
        @endforeach
      </div>
    @endif
  </div></div>
  <div class="col-lg-4"><div class="panel p-3 p-md-4">
    <div class="mb-3"><label class="form-label" for="category_id">Category</label>
      <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
        <option value="">No category</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
      </select><div class="form-text"><a href="{{ route('admin.categories.index') }}">Manage categories</a></div></div>
    <div class="mb-3"><label class="form-label" for="price">Price (₹)</label>
      <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="form-control @error('price') is-invalid @enderror" required></div>
    <div class="mb-3"><label class="form-label" for="stock">Stock quantity</label>
      <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror" required></div>
    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active))><label class="form-check-label" for="is_active">Active (visible in store)</label></div>
    <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))><label class="form-check-label" for="is_featured">Featured on homepage</label></div>
    <button class="btn btn-gold w-100">{{ $editing ? 'Save changes' : 'Add product' }}</button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-link w-100">Cancel</a>
  </div></div>
</div>
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
<script>
(() => {
  const button = document.getElementById('generate-product-details');
  const imageInput = document.getElementById('images');
  const status = document.getElementById('ai-product-status');
  const productForm = imageInput?.closest('form');
  if (!button || !imageInput || !status || !productForm) return;

  let conversionPromise = Promise.resolve();
  let conversionFailed = false;
  let selectionVersion = 0;
  let resubmittingAfterConversion = false;
  const isHeic = (file) => /\.(heic|heif)$/i.test(file.name)
    || ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'].includes(file.type.toLowerCase());
  const maxBytes = 2 * 1024 * 1024;

  async function compressImage(file) {
    if (file.size <= maxBytes) return file;
    const url = URL.createObjectURL(file);
    try {
      const image = new Image();
      image.src = url;
      await image.decode();
      const canvas = document.createElement('canvas');
      const context = canvas.getContext('2d');
      if (!context) throw new Error('Image compression is unavailable in this browser.');
      let scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
      for (let attempt = 0; attempt < 8; attempt++) {
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.8));
        if (!blob || blob.type !== 'image/webp') throw new Error('This browser cannot compress images to WebP. Try a different browser.');
        if (blob.size <= maxBytes) {
          return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp', lastModified: Date.now() });
        }
        scale *= 0.75;
      }
      throw new Error('Could not reduce this image below 2 MB. Please choose a smaller image.');
    } finally {
      URL.revokeObjectURL(url);
    }
  }

  imageInput.addEventListener('change', () => {
    const version = ++selectionVersion;
    conversionFailed = false;
    conversionPromise = (async () => {
      const selected = Array.from(imageInput.files);
      if (!selected.some((file) => isHeic(file) || file.size > maxBytes)) return;
      if (selected.some(isHeic) && typeof window.heic2any !== 'function') throw new Error('HEIC conversion could not load. Refresh the page or choose a JPG, PNG, or WebP photo.');

      status.className = 'small mt-2 text-secondary';
      status.textContent = 'Preparing images for upload…';
      const converted = [];
      for (const file of selected) {
        let prepared = file;
        if (isHeic(file)) {
          const result = await window.heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
          const jpeg = Array.isArray(result) ? result[0] : result;
          const filename = file.name.replace(/\.(heic|heif)$/i, '.jpg');
          prepared = new File([jpeg], filename, { type: 'image/jpeg', lastModified: Date.now() });
        }
        converted.push(await compressImage(prepared));
      }

      if (version !== selectionVersion) return;
      const transfer = new DataTransfer();
      converted.forEach((file) => transfer.items.add(file));
      imageInput.files = transfer.files;
      status.className = 'small mt-2 text-success';
      status.textContent = 'Images are ready to upload.';
    })().catch((error) => {
      if (version !== selectionVersion) return;
      conversionFailed = true;
      status.className = 'small mt-2 text-danger';
      status.textContent = error.message || 'Could not prepare this image. Try another image.';
    });
  });

  productForm.addEventListener('submit', async (event) => {
    if (resubmittingAfterConversion) return;
    event.preventDefault();
    const submitter = event.submitter;
    let pending;
    do {
      pending = conversionPromise;
      await pending;
    } while (pending !== conversionPromise);
    if (conversionFailed) return;
    resubmittingAfterConversion = true;
    if (submitter) productForm.requestSubmit(submitter);
    else productForm.requestSubmit();
    resubmittingAfterConversion = false;
  });

  button.addEventListener('click', async () => {
    await conversionPromise;
    if (conversionFailed) return;
    const photo = imageInput.files[0];
    if (!photo) {
      status.className = 'small mt-2 text-danger';
      status.textContent = 'Choose a product photo first.';
      imageInput.focus();
      return;
    }

    const payload = new FormData();
    payload.append('photo', photo);
    button.disabled = true;
    status.className = 'small mt-2 text-secondary';
    status.textContent = 'Reading the photo and drafting product details…';

    try {
      const response = await fetch(@json(route('admin.products.ai-details')), {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: payload,
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'Could not generate product details.');

      document.getElementById('name').value = result.name;
      document.getElementById('short_description').value = result.short_description;
      document.getElementById('description').value = result.description;
      status.className = 'small mt-2 text-success';
      status.textContent = 'Draft generated. Review the wording and verify product facts before saving.';
    } catch (error) {
      status.className = 'small mt-2 text-danger';
      status.textContent = error.message || 'Could not generate product details. Please try again.';
    } finally {
      button.disabled = false;
    }
  });
})();
</script>
@endpush
