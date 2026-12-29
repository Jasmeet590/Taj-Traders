<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Msg91Otp;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LinkPhoneController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.link-phone', ['challenge' => $request->session()->get('link_otp')]);
    }

    public function send(Request $request)
    {
        $phone = $request->user()->phone;
        if (! is_string($phone) || ! preg_match('/^[6-9][0-9]{9}$/', $phone)) {
            throw ValidationException::withMessages(['phone' => 'Add a valid mobile number to your profile first.']);
        }
        $request->session()->forget('link_otp');
        $request->session()->put('link_otp', ['user_id' => $request->user()->id, 'phone' => $phone, 'expires' => now()->addMinutes(10)->timestamp, 'attempts' => 0]);
        return redirect()->route('account.phone-otp');
    }

    public function verify(Request $request, Msg91Otp $service)
    {
        $data = $request->validate(['access_token' => ['required', 'string', 'max:4096']]);
        $challenge = $request->session()->get('link_otp');
        if (! $challenge || $challenge['user_id'] !== $request->user()->id || $challenge['phone'] !== $request->user()->phone || $challenge['expires'] < now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget('link_otp');
            throw ValidationException::withMessages(['otp' => 'The code has expired or your phone number changed. Request a new code.']);
        }
        $challenge['attempts']++;
        $request->session()->put('link_otp', $challenge);
        try {
            $valid = $service->verifyWidgetToken($data['access_token'], $challenge['phone']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['otp' => $e->getMessage()]);
        }
        if (! $valid) {
            throw ValidationException::withMessages(['otp' => 'The verified phone number did not match.']);
        }
        $request->session()->forget('link_otp');
        try {
            DB::transaction(function () use ($request, $challenge) {
                DB::table('verified_phones')->where('user_id', $request->user()->id)->delete();
                DB::table('verified_phones')->insert(['user_id' => $request->user()->id, 'phone' => $challenge['phone'], 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['otp' => 'Could not link this number. It may already be linked to another account.']);
        }
        return redirect()->route('account.profile')->with('success', 'Your mobile number is verified for OTP sign-in.');
    }
}
