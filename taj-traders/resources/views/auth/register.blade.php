@extends('layouts.app')
@section('title', 'Create account - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-3">Create your account</h1>
  <form method="POST" action="{{ route('register') }}">@csrf
    @foreach ([['name','Full name','text','name'],['email','Email address','email','email'],['phone','Mobile number','tel','tel']] as [$n,$l,$t,$ac])
      <div class="mb-3"><label class="form-label" for="{{ $n }}">{{ $l }}</label>
        <input id="{{ $n }}" type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" autocomplete="{{ $ac }}" class="form-control @error($n) is-invalid @enderror" required @if($n==='phone') inputmode="numeric" maxlength="10" @endif>
        @error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    @endforeach
    <div class="mb-3"><label class="form-label" for="password">Password <span class="text-secondary small">(minimum 8 characters)</span></label>
      <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
      @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm password</label>
      <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <button class="btn btn-taj w-100">Create account</button>
  </form>
  <p class="text-center small mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
</div>
@endsection
