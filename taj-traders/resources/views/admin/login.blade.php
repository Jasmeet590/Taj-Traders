<!DOCTYPE html>
<html lang="en">
<head>@include('partials.head')<title>Admin login - Taj Traders</title><meta name="robots" content="noindex,nofollow"></head>
<body class="admin-body">
<div class="container">
  <div class="auth-card panel p-4">
    <div class="brand mb-3"><img src="{{ asset('images/logo.svg') }}" alt=""><span><span class="brand-word">Taj Traders</span><span class="brand-sub">Admin panel</span></span></div>
    @include('partials.alerts')
    <h1 class="h4 mb-3">Administrator login</h1>
    <form method="POST" action="{{ route('admin.login.submit') }}">@csrf
      <div class="mb-3"><label class="form-label" for="email">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Keep me signed in</label></div>
      <button class="btn btn-taj w-100">Log in</button>
    </form>
  </div>
</div>
</body></html>
