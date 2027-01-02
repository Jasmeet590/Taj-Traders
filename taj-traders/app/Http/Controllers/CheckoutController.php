<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\SitewideDiscount;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $cart = $user->cart()->firstOrCreate([]);
        $cart->load('items.product.images');

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $minimum = StoreSetting::findOrFail(1)->minimum_order_amount;
        if ((int) round($cart->subtotal() * 100) < (int) round((float) $minimum * 100)) {
            return redirect()->route('cart.index')->with('error', 'The minimum order subtotal is ₹'.number_format((float) $minimum, 2).'.');
        }

        $request->session()->put('checkout_prices', $cart->items->mapWithKeys(fn ($item) => [
            $item->product_id => ['price' => $item->product->effective_price, 'quantity' => $item->quantity],
        ])->all());

        $address = $user->addresses()->orderByDesc('is_default')->latest()->first();

        return view('shop.checkout', [
            'items' => $cart->items,
            'subtotal' => $cart->subtotal(),
            'shipping' => 0,
            'address' => $address,
            'user' => $user,
        ]);
    }

    public function place(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['required', 'email', 'max:150'],
            'address_line' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'payment_method' => ['required', 'in:cod'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'pincode.digits' => 'PIN code must be exactly 6 digits.',
            'payment_method.in' => 'Cash on Delivery is the only available payment method.',
        ]);

        $user = $request->user();
        $cart = $user->cart()->firstOrCreate([]);
        $cart->load('items');

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $confirmedPrices = $request->session()->get('checkout_prices', []);
        if (count($confirmedPrices) !== $cart->items->count()) {
            return redirect()->route('checkout.show')->with('error', 'Your cart has changed. Please review your order before placing it.');
        }

        try {
            $order = DB::transaction(function () use ($cart, $user, $data, $confirmedPrices) {
                $subtotalCents = 0;
                $lines = [];
                $minimum = StoreSetting::whereKey(1)->lockForUpdate()->firstOrFail()->minimum_order_amount;
                // Lock the offer while checking and recording all order prices.
                $sitewide = SitewideDiscount::whereKey(1)->lockForUpdate()->first();
                $pricingTime = now();

                foreach ($cart->items as $item) {
                    // Lock rows so two customers can't buy the last unit at the same time.
                    $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                    if (! $product || ! $product->is_active || $product->stock < $item->quantity) {
                        throw new \RuntimeException(
                            ($product->name ?? 'A product').' does not have enough stock. Please update your cart.'
                        );
                    }
                    $price = $product->effectivePriceAt($sitewide, $pricingTime);
                    $confirmed = $confirmedPrices[$product->id] ?? null;
                    if (! $confirmed || $confirmed['price'] !== $price || (int) $confirmed['quantity'] !== (int) $item->quantity) {
                        throw new \RuntimeException('A price or quantity has changed. Please review your cart before placing your order.');
                    }
                    $subtotalCents += (int) round((float) $price * 100) * $item->quantity;
                    $lines[] = [$product, $item->quantity, $price];
                }

                if ($subtotalCents < (int) round((float) $minimum * 100)) {
                    throw new \RuntimeException('The minimum order subtotal is ₹'.number_format((float) $minimum, 2).'. Please add more items.');
                }
                $subtotal = $subtotalCents / 100;

                $address = $user->addresses()->create([
                    'name' => $data['customer_name'],
                    'phone' => $data['phone'],
                    'address_line' => $data['address_line'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'pincode' => $data['pincode'],
                    'is_default' => ! $user->addresses()->exists(),
                ]);

                $order = Order::create([
                    'order_number' => Order::generateNumber(),
                    'user_id' => $user->id,
                    'address_id' => $address->id,
                    'customer_name' => $data['customer_name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'address_line' => $data['address_line'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'pincode' => $data['pincode'],
                    'payment_method' => 'cod',
                    'subtotal' => $subtotal,
                    'shipping_charge' => 0,
                    'total' => $subtotal,
                    'status' => 'pending',
                ]);

                foreach ($lines as [$product, $qty, $price]) {
                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'price' => $price,
                        'quantity' => $qty,
                    ]);
                    $product->decrement('stock', $qty);
                }

                $cart->items()->delete();

                return $order;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        $request->session()->forget('checkout_prices');

        return redirect()->route('orders.confirmation', $order);
    }
}
