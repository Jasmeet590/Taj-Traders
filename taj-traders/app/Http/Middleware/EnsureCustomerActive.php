<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureCustomerActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();
        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Your account has been deactivated. Please contact support.']);
        }
        return $next($request);
    }
}
