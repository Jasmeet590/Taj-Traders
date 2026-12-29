<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        return view('account.dashboard', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->paginate(8),
            'stats' => [
                'total' => $user->orders()->count(),
                'open' => $user->orders()->whereNotIn('status', ['delivered', 'cancelled'])->count(),
                'delivered' => $user->orders()->where('status', 'delivered')->count(),
            ],
        ]);
    }

    public function showOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items.product.images');
        return view('account.order', compact('order'));
    }

    public function confirmation(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items');
        return view('account.confirmation', compact('order'));
    }

    public function cancelOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if ($order->status !== 'pending') {
            return back()->with('error', 'Only pending orders can be cancelled. Please contact support.');
        }
        $order->cancelAndRestock();
        return back()->with('success', 'Your order has been cancelled.');
    }

    public function editProfile(Request $request) { return view('account.profile', ['user' => $request->user()]); }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'current_password' => ['nullable', 'required_with:password', 'current_password:web'],
            'password' => ['nullable', 'min:8', 'confirmed'],
        ], ['phone.regex' => 'Enter a valid 10-digit Indian mobile number.']);

        DB::transaction(function () use ($user, $data) {
            if ($user->phone !== $data['phone']) {
                DB::table('verified_phones')->where('user_id', $user->id)->delete();
            }
            $user->name = $data['name'];
            $user->phone = $data['phone'];
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
        });

        return back()->with('success', 'Your profile has been updated.');
    }
}
