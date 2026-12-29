@extends('layouts.app')
@section('title', 'Create account - Taj Traders')
@section('content')
<div class="auth-card panel p-4">
  <h1 class="h3 mb-3">Create your account</h1>
  <p class="text-secondary small">We’ll send an OTP to verify your mobile number before creating your account.</p>
  <form method="POST" action="{{ route('register') }}">@csrf
    @foreach ([['name','Full name','text','name'],['email','Email address','email','email']] as [$n,$l,$t,$ac])
      <div class="mb-3"><label class="form-label" for="{{ $n }}">{{ $l }}</label>
        <input id="{{ $n }}" type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" autocomplete="{{ $ac }}" class="form-control @error($n) is-invalid @enderror" required @if($n==='phone') inputmode="numeric" maxlength="10" @endif>
        @error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    @endforeach
    <div class="mb-3">
      <label class="form-label" for="phone">Mobile number</label>
      <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel-national" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" class="form-control @error('phone') is-invalid @enderror" required>
      @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div id="register-captcha" class="mt-2"></div>
      <button type="button" id="register-send-otp" class="btn btn-outline-taj btn-sm mt-2" disabled>Send OTP</button>
      <div id="register-otp-area" class="mt-2" hidden>
        <label class="form-label small" for="register-otp">One-time code</label>
        <div class="d-flex gap-2"><input id="register-otp" class="form-control form-control-sm" inputmode="numeric" autocomplete="one-time-code" maxlength="10"><button type="button" id="register-verify-otp" class="btn btn-taj btn-sm">Verify OTP</button></div>
        <button type="button" id="register-resend-otp" class="btn btn-link btn-sm px-0">Resend OTP</button>
      </div>
      <div id="register-otp-status" class="small mt-2" role="status" aria-live="polite">Loading mobile verification…</div>
    </div>
    <div class="mb-3"><label class="form-label" for="password">Password <span class="text-secondary small">(minimum 8 characters)</span></label>
      <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
      @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm password</label>
      <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <button id="register-submit" class="btn btn-taj w-100" disabled>Register</button>
  </form>
  <p class="text-center small mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
</div>
@endsection

@push('scripts')
@if (config('services.msg91.widget_id') && config('services.msg91.widget_token'))
<script src="{{ asset('js/otp-cooldown.js') }}"></script>
<script>
(() => {
  const phone = document.getElementById('phone');
  const send = document.getElementById('register-send-otp');
  const verify = document.getElementById('register-verify-otp');
  const resend = document.getElementById('register-resend-otp');
  const submit = document.getElementById('register-submit');
  const area = document.getElementById('register-otp-area');
  const status = document.getElementById('register-otp-status');
  const cooldown = window.createOtpCooldown(send, resend);
  let selectedPhone = '';
  let busy = false;
  let ready = false;
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const message = (text) => { status.textContent = text; };
  async function post(url, data) {
    const response = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(data) });
    const result = await response.json();
    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Please try again.');
    return result;
  }
  const fail = () => { busy = false; cooldown.setBusy(false); verify.disabled = false; message('Verification failed. Check the CAPTCHA or code and try again.'); };
  phone.addEventListener('input', () => {
    submit.disabled = true; selectedPhone = ''; area.hidden = true;
    send.hidden = false;
    message('Complete the CAPTCHA and verify your mobile number.');
  });
  window.initRegistrationOtp = () => {
    try {
      window.initSendOTP({ widgetId: @json(config('services.msg91.widget_id')), tokenAuth: @json(config('services.msg91.widget_token')), exposeMethods: true, captchaRenderId: 'register-captcha', success: () => {}, failure: () => {} });
      ready = true; cooldown.setReady(true); message('Complete the CAPTCHA and verify your mobile number.');
    } catch (error) { message('Could not load mobile verification. Refresh and try again.'); }
  };
  send.addEventListener('click', async () => {
    if (busy || cooldown.active()) return;
    const number = phone.value.trim();
    if (!/^[6-9][0-9]{9}$/.test(number)) { message('Enter a valid 10-digit Indian mobile number.'); return; }
    if (typeof window.sendOtp !== 'function') { message('Mobile verification is still loading. Please try again.'); return; }
    busy = true; cooldown.setBusy(true); submit.disabled = true; area.hidden = true; message('Preparing verification…');
    try {
      await post(@json(route('register.phone.start')), { phone: number });
      if (phone.value.trim() !== number) { busy = false; cooldown.setBusy(false); return; }
      selectedPhone = number;
      window.sendOtp('91' + number, () => {
        busy = false; cooldown.start(); cooldown.setBusy(false);
        if (phone.value.trim() !== number) return;
        send.hidden = true; area.hidden = false; message('OTP sent. Enter the code below.');
      }, fail);
    } catch (error) { busy = false; cooldown.setBusy(false); message(error.message || 'Could not start verification.'); }
  });
  verify.addEventListener('click', () => {
    if (busy || !selectedPhone || phone.value.trim() !== selectedPhone) return;
    const code = document.getElementById('register-otp').value.trim();
    if (!/^\d{4,10}$/.test(code)) { message('Enter the code you received.'); return; }
    if (typeof window.verifyOtp !== 'function') return fail();
    const number = selectedPhone;
    busy = true; verify.disabled = true; message('Verifying OTP…');
    window.verifyOtp(code, async (data) => {
      const token = typeof data === 'string' ? data : data?.message;
      if (typeof token !== 'string' || !token) return fail();
      try {
        await post(@json(route('register.phone.verify')), { access_token: token });
        busy = false; verify.disabled = false;
        if (phone.value.trim() !== number || selectedPhone !== number) return;
        submit.disabled = false; area.hidden = true; message('Mobile number verified. You can register now.');
      } catch (error) { busy = false; verify.disabled = false; message(error.message || 'Could not verify your number.'); }
    }, fail);
  });
  resend.addEventListener('click', () => {
    if (busy || cooldown.active() || !selectedPhone || phone.value.trim() !== selectedPhone || typeof window.retryOtp !== 'function') return;
    busy = true; cooldown.setBusy(true);
    window.retryOtp(null, () => { busy = false; cooldown.start(); cooldown.setBusy(false); message('A new OTP was sent.'); }, fail);
  });
})();
</script>
<script src="https://verify.msg91.com/otp-provider.js" onload="window.initRegistrationOtp()" onerror="document.getElementById('register-otp-status').textContent='Could not load mobile verification. Refresh and try again.'"></script>
@else
<script>document.getElementById('register-otp-status').textContent = 'Mobile verification is not configured. Please contact support.';</script>
@endif
@endpush
