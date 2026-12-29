@if (! config('services.msg91.widget_id') || ! config('services.msg91.widget_token'))
  <div class="alert alert-warning">Mobile verification is not configured. Please contact support.</div>
@else
  <div id="otp-captcha" class="mb-3"></div>
  <button type="button" id="otp-send" class="btn btn-outline-taj w-100 mb-3" disabled>Send OTP</button>
  <div id="otp-code-area" hidden>
    <label class="form-label" for="otp-code">One-time code</label>
    <input id="otp-code" class="form-control mb-3" inputmode="numeric" autocomplete="one-time-code" maxlength="10">
    <button type="button" id="otp-check" class="btn btn-taj w-100 mb-2">Verify OTP</button>
    <button type="button" id="otp-retry" class="btn btn-link w-100">Resend OTP</button>
  </div>
  <div id="otp-status" class="small mt-2" role="status" aria-live="polite">Loading verification…</div>
  <form id="otp-complete" method="POST" action="{{ $verifyRoute }}">@csrf<input type="hidden" name="access_token" id="otp-access-token"></form>
  @push('scripts')
  <script src="{{ asset('js/otp-cooldown.js') }}"></script>
  <script>
  (() => {
    const send = document.getElementById('otp-send');
    const verify = document.getElementById('otp-check');
    const retry = document.getElementById('otp-retry');
    const status = document.getElementById('otp-status');
    const area = document.getElementById('otp-code-area');
    const cooldown = window.createOtpCooldown(send, retry);
    const phone = @json('91'.$phone);
    const failed = () => { status.textContent = 'Verification failed. Please check the CAPTCHA or try again.'; cooldown.setBusy(false); verify.disabled = false; };
    const config = {
      widgetId: @json(config('services.msg91.widget_id')),
      tokenAuth: @json(config('services.msg91.widget_token')),
      exposeMethods: true,
      captchaRenderId: 'otp-captcha',
      success: () => {}, failure: () => {},
    };
    window.tajOtpInit = () => {
      try { window.initSendOTP(config); cooldown.setReady(true); status.textContent = 'Complete the CAPTCHA, then send your code.'; }
      catch (error) { status.textContent = 'Could not load mobile verification. Refresh and try again.'; }
    };
    send.addEventListener('click', () => {
      if (cooldown.active() || typeof window.sendOtp !== 'function') return;
      cooldown.setBusy(true); status.textContent = 'Sending OTP…';
      window.sendOtp(phone, () => { cooldown.start(); cooldown.setBusy(false); send.hidden = true; area.hidden = false; status.textContent = 'OTP sent. Enter your code.'; }, failed);
    });
    verify.addEventListener('click', () => {
      const code = document.getElementById('otp-code').value.trim();
      if (!/^\d{4,10}$/.test(code)) { status.textContent = 'Enter the code you received.'; return; }
      if (typeof window.verifyOtp !== 'function') return failed();
      verify.disabled = true; status.textContent = 'Verifying…';
      window.verifyOtp(code, (data) => {
        const token = typeof data === 'string' ? data : data?.message;
        if (typeof token !== 'string' || !token) return failed();
        document.getElementById('otp-access-token').value = token;
        document.getElementById('otp-complete').requestSubmit();
      }, failed);
    });
    retry.addEventListener('click', () => {
      if (cooldown.active() || typeof window.retryOtp !== 'function') return;
      cooldown.setBusy(true);
      window.retryOtp(null, () => { cooldown.start(); cooldown.setBusy(false); status.textContent = 'A new OTP was sent.'; }, failed);
    });
  })();
  </script>
  <script src="https://verify.msg91.com/otp-provider.js" onload="window.tajOtpInit()" onerror="document.getElementById('otp-status').textContent='Could not load mobile verification. Please try again.'"></script>
  @endpush
@endif
