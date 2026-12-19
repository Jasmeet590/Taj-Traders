@extends('layouts.admin')
@section('title', 'My profile')
@section('content')
<h1 class="h3 mb-3">My profile</h1>
<div class="row g-4">
  <div class="col-lg-6"><div class="panel p-3 p-md-4">
    <h2 class="h5">Profile details</h2>
    <form method="POST" action="{{ route('admin.profile.update') }}">@csrf @method('PUT')
      <div class="mb-3"><label class="form-label" for="name">Name</label><input id="name" name="name" value="{{ old('name', $admin->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="mb-3"><label class="form-label" for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email', $admin->email) }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <button class="btn btn-taj">Save profile</button>
    </form>
  </div></div>
  <div class="col-lg-6"><div class="panel p-3 p-md-4">
    <h2 class="h5">Change password</h2>
    <form method="POST" action="{{ route('admin.profile.password') }}">@csrf @method('PUT')
      @foreach ([['current_password','Current password','current-password'],['password','New password (min. 8 characters)','new-password'],['password_confirmation','Confirm new password','new-password']] as [$n,$l,$ac])
        <div class="mb-3"><label class="form-label" for="{{ $n }}">{{ $l }}</label><input id="{{ $n }}" type="password" name="{{ $n }}" autocomplete="{{ $ac }}" class="form-control @error($n) is-invalid @enderror" required>@error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      @endforeach
      <button class="btn btn-taj">Change password</button>
    </form>
  </div></div>
</div>
@endsection
