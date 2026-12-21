<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GuestCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }

    public function register(Request $request, GuestCart $guestCart)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
        ]);

        $user = User::create($data);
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
