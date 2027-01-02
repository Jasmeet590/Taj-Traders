<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\GuestCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, GuestCart $guestCart)
    {
        if ($request->user()) {
            $cart = $request->user()->cart()->firstOrCreate([]);
            $cart->load('items.product.images');
            $items = $cart->items;
            $subtotal = $cart->subtotal();
        } else {
            $items = $guestCart->items($request);
            $subtotal = $items->sum(fn ($item) => $item->line_total);
        }

        $minimumOrder = StoreSetting::findOrFail(1)->minimum_order_amount;
        $remaining = max(0, (int) round((float) $minimumOrder * 100) - (int) round($subtotal * 100)) / 100;

        return view('shop.cart', compact('items', 'subtotal', 'minimumOrder', 'remaining'));
    }

    public function add(Request $request, Product $product, GuestCart $guestCart)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);

        if ($product->stock < 1) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sorry, this product is out of stock.'], 422);
            }
            return back()->with('error', 'Sorry, this product is out of stock.');
        }

        if (! $request->user()) {
            $contents = $guestCart->contents($request);
            if (! $guestCart->hasProductSlot($request, $product->id)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Your guest cart can hold up to 30 different products.'], 422);
                }
                return redirect()->route('cart.index')->with('error', 'Your guest cart can hold up to 30 different products.');
            }
            $wanted = ($contents[$product->id] ?? 0) + $data['quantity'];
            $contents[$product->id] = min($wanted, $product->stock, 100);
            $guestCart->save($contents);
            if ($request->expectsJson()) {
                return response()->json(['quantity' => $contents[$product->id], 'cartCount' => array_sum($contents), 'message' => $wanted > $contents[$product->id] ? 'Maximum available quantity reached.' : '']);
            }
            $message = $wanted > $product->stock
                ? "Only {$product->stock} in stock. We set your cart to the maximum available."
                : 'Added to your cart. Your cart will be saved on this device for 30 days.';

            return redirect()->route('cart.index')->with($wanted > $product->stock ? 'error' : 'success', $message);
        }

        $cart = $request->user()->cart()->firstOrCreate([]);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + $data['quantity'];
        $item->quantity = min($wanted, $product->stock, 100);
        $item->save();

        if ($request->expectsJson()) {
            return response()->json(['quantity' => $item->quantity, 'cartCount' => (int) $cart->items()->sum('quantity'), 'message' => $wanted > $item->quantity ? 'Maximum available quantity reached.' : '']);
        }

        $msg = $wanted > $product->stock
            ? "Only {$product->stock} in stock. We set your cart to the maximum available."
            : 'Added to your cart.';

        return redirect()->route('cart.index')->with($wanted > $product->stock ? 'error' : 'success', $msg);
    }

    public function update(Request $request, Product $product, GuestCart $guestCart)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);

        if (! $request->user()) {
            $contents = $guestCart->contents($request);
            abort_unless(array_key_exists($product->id, $contents), 404);
            abort_unless($product->is_active, 404);
            $contents[$product->id] = min($data['quantity'], max($product->stock, 1));
            $guestCart->save($contents);

            if ($request->expectsJson()) {
                return response()->json(['quantity' => $contents[$product->id], 'cartCount' => array_sum($contents)]);
            }

            return back()->with('success', 'Cart updated.');
        }

        $item = $request->user()->cart()->firstOrCreate([])->items()->where('product_id', $product->id)->firstOrFail();

        $item->quantity = min($data['quantity'], max($item->product->stock, 1));
        $item->save();

        if ($request->expectsJson()) {
            return response()->json(['quantity' => $item->quantity, 'cartCount' => (int) $request->user()->cart->items()->sum('quantity')]);
        }

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request, Product $product, GuestCart $guestCart)
    {
        if (! $request->user()) {
            $contents = $guestCart->contents($request);
            abort_unless(array_key_exists($product->id, $contents), 404);
            unset($contents[$product->id]);
            $guestCart->save($contents);

            if ($request->expectsJson()) {
                return response()->json(['quantity' => 0, 'cartCount' => array_sum($contents)]);
            }

            return back()->with('success', 'Item removed from your cart.');
        }

        $item = $request->user()->cart()->firstOrCreate([])->items()->where('product_id', $product->id)->firstOrFail();
        $item->delete();
        if ($request->expectsJson()) {
            return response()->json(['quantity' => 0, 'cartCount' => (int) $request->user()->cart->items()->sum('quantity')]);
        }
        return back()->with('success', 'Item removed from your cart.');
    }
}
