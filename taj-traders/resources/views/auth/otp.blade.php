@extends('layouts.app')
@section('title', 'Mobile OTP - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-3">{{ ($challenge['purpose'] ?? '') === 'registration' ? 'Verify your mobile number' : 'Log in with OTP' }}</h1>
  @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @if ($challenge && $challenge['expires'] >= now()->timestamp)
    <p>Verify {{ $challenge['phone'] }} to continue.</p>
    @include('auth.partials.otp-widget', ['phone' => $challenge['phone'], 'verifyRoute' => route('otp.verify')])
    <form method="POST" action="{{ route('otp.cancel') }}" class="mt-3">@csrf<button type="submit" class="btn btn-link btn-sm p-0">Change details</button></form>
  @else
    <form method="POST" action="{{ route('otp.send') }}">@csrf
      <div class="mb-3"><label class="form-label" for="phone">Indian mobile number</label><input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" pattern="[6-9][0-9]{9}" maxlength="10" value="{{ old('phone') }}" class="form-control" required></div>
      <button class="btn btn-taj w-100">Continue</button>
    </form>
  @endif
  <p class="small mt-3 mb-0"><a href="{{ route('login') }}">Use email and password</a></p>
</div>
@endsection
