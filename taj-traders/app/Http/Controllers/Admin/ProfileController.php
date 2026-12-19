<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit() { return view('admin.profile', ['admin' => Auth::guard('admin')->user()]); }

    public function update(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('admins', 'email')->ignore($admin->id)],
        ]);
        $admin->update($data);
        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => ['required', 'min:8', 'confirmed', 'different:current_password'],
        ]);
        Auth::guard('admin')->user()->update(['password' => $data['password']]);
        return back()->with('success', 'Password changed.');
    }
}
