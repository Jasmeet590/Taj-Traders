<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Msg91Otp;
use App\Support\GuestCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OtpController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.otp', ['challenge' => $request->session()->get('otp.challenge')]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'regex:/^[6-9][0-9]{9}$/']]);
        $request->session()->forget(['otp.challenge', 'otp.registration', 'otp.verified']);
        $request->session()->put('otp.challenge', ['phone' => $data['phone'], 'purpose' => 'login', 'expires' => now()->addMinutes(10)->timestamp, 'attempts' => 0]);
        return redirect()->route('otp.show');
    }

    public function cancel(Request $request)
    {
        $purpose = $request->session()->get('otp.challenge.purpose');
        $request->session()->forget(['otp.challenge', 'otp.registration']);
        return redirect()->route($purpose === 'registration' ? 'register' : 'otp.show');
    }

    public function verify(Request $request, Msg91Otp $service, GuestCart $guestCart)
    {
        $data = $request->validate(['access_token' => ['required', 'string', 'max:4096']]);
        $challenge = $request->session()->get('otp.challenge');
        if (! $challenge || $challenge['expires'] < now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget(['otp.challenge', 'otp.registration']);
            throw ValidationException::withMessages(['otp' => 'The code has expired or too many attempts were made. Request a new code.']);
        }
        $challenge['attempts']++;
        $request->session()->put('otp.challenge', $challenge);
        try {
            $valid = $service->verifyWidgetToken($data['access_token'], $challenge['phone']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['otp' => $e->getMessage()]);
        }
        if (! $valid) {
            throw ValidationException::withMessages(['otp' => 'The verified phone number did not match. Request a new code.']);
        }
        $request->session()->forget('otp.challenge');
        if (($challenge['purpose'] ?? null) !== 'login') {
            throw ValidationException::withMessages(['phone' => 'Please start again.']);
        }
        $binding = DB::table('verified_phones')->where('phone', $challenge['phone'])->first();
        if ($binding) {
            $user = User::find($binding->user_id);
            if (! $user || ! $user->is_active) {
                throw ValidationException::withMessages(['phone' => 'Unable to sign in. Please contact support.']);
            }
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $guestCart->mergeIntoUser($request, $user);
            return redirect()->intended(route('home'));
        }
        throw ValidationException::withMessages(['phone' => 'This number is not enabled for OTP sign-in. Register or sign in with your email and password, then verify your number in your profile.']);
    }

}
