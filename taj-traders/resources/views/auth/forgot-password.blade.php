@extends('layouts.app')
@section('title', 'Reset password - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-2">Forgot your password?</h1>
  <p class="text-secondary">Enter your email and we will send you a link to choose a new one.</p>
  <form method="POST" action="{{ route('password.email') }}">@csrf
    <div class="mb-3"><label class="form-label" for="email">Email address</label>
      <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
      @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <button class="btn btn-taj w-100">Email reset link</button>
  </form>
  <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Back to log in</a></p>
</div>
@endsection
