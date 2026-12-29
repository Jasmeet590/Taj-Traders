<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Msg91Otp;
use App\Support\GuestCart;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CustomerAuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }

    public function startPhoneVerification(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'regex:/^[6-9][0-9]{9}$/', 'unique:users,phone', 'unique:verified_phones,phone']]);
        $request->session()->forget(['registration_phone', 'registration_challenge']);
        $request->session()->put('registration_challenge', ['phone' => $data['phone'], 'expires' => now()->addMinutes(10)->timestamp, 'attempts' => 0]);
        return response()->json(['message' => 'Ready to verify.']);
    }

    public function verifyPhone(Request $request, Msg91Otp $service)
    {
        $data = $request->validate(['access_token' => ['required', 'string', 'max:4096']]);
        $challenge = $request->session()->get('registration_challenge');
        if (! $challenge || $challenge['expires'] < now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget('registration_challenge');
            throw ValidationException::withMessages(['phone' => 'Verification expired. Please request a new OTP.']);
        }
        $challenge['attempts']++;
        $request->session()->put('registration_challenge', $challenge);
        try {
            $valid = $service->verifyWidgetToken($data['access_token'], $challenge['phone']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['phone' => $e->getMessage()]);
        }
        if (! $valid) {
            throw ValidationException::withMessages(['phone' => 'The verified phone number did not match.']);
        }
        $request->session()->forget('registration_challenge');
        $request->session()->put('registration_phone', ['phone' => $challenge['phone'], 'expires' => now()->addMinutes(10)->timestamp]);
        return response()->json(['message' => 'Mobile number verified.']);
    }

    public function register(Request $request, GuestCart $guestCart)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/', 'unique:users,phone', 'unique:verified_phones,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
        ]);

        $verified = $request->session()->get('registration_phone');
        if (! $verified || $verified['expires'] < now()->timestamp || ! hash_equals($verified['phone'], $data['phone'])) {
            throw ValidationException::withMessages(['phone' => 'Verify this mobile number before registering.']);
        }
        try {
            $user = DB::transaction(function () use ($data) {
                $user = User::create($data + ['is_active' => true]);
                DB::table('verified_phones')->insert(['user_id' => $user->id, 'phone' => $data['phone'], 'created_at' => now(), 'updated_at' => now()]);
                return $user;
            });
        } catch (QueryException $e) {
            report($e);
            throw ValidationException::withMessages(['phone' => 'Could not create the account. The email or phone number may already be in use.']);
        }
        $request->session()->forget(['registration_phone', 'registration_challenge']);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $guestCart->mergeIntoUser($request, $user);
        return redirect()->route('home')->with('success', 'Welcome to Taj Traders, '.$user->name.'!');
    }

    public function showLogin() { return view('auth.login'); }

    public function login(Request $request, GuestCart $guestCart)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('web')->attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $guestCart->mergeIntoUser($request, $request->user());
            return redirect()->intended(route('home'));
        }

        $inactive = User::where('email', $credentials['email'])->where('is_active', false)->exists();

        return back()->withInput($request->only('email'))->withErrors([
            'email' => $inactive
                ? 'Your account has been deactivated. Please contact support.'
                : 'These credentials do not match our records.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken(); // keeps any admin session untouched
        return redirect()->route('home')->with('success', 'You have been logged out.');
    }
}
