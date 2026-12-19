<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $orders = Order::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")))
            ->withCount('items')
            ->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load('items.product', 'user');
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);

        if ($order->is_cancelled) {
            return back()->with('error', 'A cancelled order cannot be changed.');
        }

        if ($data['status'] === 'cancelled') {
            return $this->cancel($order);
        }

        $order->update(['status' => $data['status']]);
        return back()->with('success', 'Order status updated to '.ucfirst($data['status']).'.');
    }

    public function cancel(Order $order)
    {
        if (! $order->cancelAndRestock()) {
            return back()->with('error', 'This order cannot be cancelled (it is already cancelled or delivered).');
        }
        return back()->with('success', 'Order cancelled and stock returned.');
    }
}
