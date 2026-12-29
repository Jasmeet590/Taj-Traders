@extends('layouts.app')
@section('title', 'Verify mobile - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-3">Verify your mobile</h1>
  @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @if ($challenge && $challenge['expires'] >= now()->timestamp)
    <p>Verify {{ $challenge['phone'] }} for OTP sign-in.</p>
    @include('auth.partials.otp-widget', ['phone' => $challenge['phone'], 'verifyRoute' => route('account.phone-otp.verify')])
  @else
    <p>We will verify the mobile number saved in your profile.</p>
    <form method="POST" action="{{ route('account.phone-otp.send') }}">@csrf<button class="btn btn-taj w-100">Continue</button></form>
  @endif
  <p class="small mt-3 mb-0"><a href="{{ route('account.profile') }}">Back to profile</a></p>
</div>
@endsection
