<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'products' => Product::count(),
                'customers' => User::count(),
                'orders' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'delivered' => Order::where('status', 'delivered')->count(),
                // Sales = value of all orders that were not cancelled
                'sales' => (float) Order::where('status', '!=', 'cancelled')->sum('total'),
            ],
            'recent' => Order::latest()->take(8)->get(),
            'lowStock' => Product::where('stock', '<=', 5)->orderBy('stock')->take(5)->get(),
            'storeSetting' => StoreSetting::findOrFail(1),
        ]);
    }

    public function updateMinimumOrder(Request $request)
    {
        $data = $request->validate(['minimum_order_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99']]);
        StoreSetting::findOrFail(1)->update($data);

        return redirect()->route('admin.dashboard')->with('success', 'Minimum order amount updated.');
    }
}
