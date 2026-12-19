@extends('layouts.app')
@section('title', 'Choose a new password - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-3">Choose a new password</h1>
  <form method="POST" action="{{ route('password.update') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3"><label class="form-label" for="email">Email address</label>
      <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>
      @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="password">New password</label>
      <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
      @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label>
      <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required></div>
    <button class="btn btn-taj w-100">Reset password</button>
  </form>
</div>
@endsection
