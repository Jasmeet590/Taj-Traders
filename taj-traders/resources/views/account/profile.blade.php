@extends('layouts.app')
@section('title', 'Edit profile - Taj Traders')
@section('content')
<div class="panel p-4 mx-auto" style="max-width:560px">
  <h1 class="h3 mb-3">Edit profile</h1>
  <form method="POST" action="{{ route('account.profile.update') }}">@csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="name">Full name</label>
      <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
      @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="email">Email address</label>
      <input id="email" value="{{ $user->email }}" class="form-control" disabled><div class="form-text">To change your email, contact support.</div></div>
    <div class="mb-3"><label class="form-label" for="phone">Mobile number</label>
      <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="10" required>
      @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <hr><h2 class="h6">Change password <span class="text-secondary fw-normal">(optional)</span></h2>
    @foreach ([['current_password','Current password'],['password','New password'],['password_confirmation','Confirm new password']] as [$n,$l])
      <div class="mb-3"><label class="form-label" for="{{ $n }}">{{ $l }}</label>
        <input id="{{ $n }}" type="password" name="{{ $n }}" class="form-control @error($n) is-invalid @enderror" autocomplete="{{ $n === 'current_password' ? 'current-password' : 'new-password' }}">
        @error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    @endforeach
    <button class="btn btn-taj">Save changes</button>
  </form>
  <hr>
  <p class="small">To sign in with OTP, first save your mobile number and verify it.</p>
  <a href="{{ route('account.phone-otp') }}" class="btn btn-outline-taj">Verify mobile for OTP sign-in</a>
</div>
@endsection
