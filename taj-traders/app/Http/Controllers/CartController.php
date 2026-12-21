<?php

namespace App\Http\Controllers;

use App\Models\Product;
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
            $subtotal = $items->sum(fn ($item) => $item->product->price * $item->quantity);
        }

        return view('shop.cart', compact('items', 'subtotal'));
    }

    public function add(Request $request, Product $product, GuestCart $guestCart)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);

        if ($product->stock < 1) {
            return back()->with('error', 'Sorry, this product is out of stock.');
        }

        if (! $request->user()) {
            $contents = $guestCart->contents($request);
            if (! $guestCart->hasProductSlot($request, $product->id)) {
                return redirect()->route('cart.index')->with('error', 'Your guest cart can hold up to 30 different products.');
            }
            $wanted = ($contents[$product->id] ?? 0) + $data['quantity'];
            $contents[$product->id] = min($wanted, $product->stock);
            $guestCart->save($contents);
            $message = $wanted > $product->stock
                ? "Only {$product->stock} in stock. We set your cart to the maximum available."
                : 'Added to your cart. Your cart will be saved on this device for 30 days.';

            return redirect()->route('cart.index')->with($wanted > $product->stock ? 'error' : 'success', $message);
        }

        $cart = $request->user()->cart()->firstOrCreate([]);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + $data['quantity'];
        $item->quantity = min($wanted, $product->stock);
        $item->save();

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

            return back()->with('success', 'Cart updated.');
        }

        $item = $request->user()->cart()->firstOrCreate([])->items()->where('product_id', $product->id)->firstOrFail();

        $item->quantity = min($data['quantity'], max($item->product->stock, 1));
        $item->save();

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request, Product $product, GuestCart $guestCart)
    {
        if (! $request->user()) {
            $contents = $guestCart->contents($request);
            abort_unless(array_key_exists($product->id, $contents), 404);
            unset($contents[$product->id]);
            $guestCart->save($contents);

            return back()->with('success', 'Item removed from your cart.');
        }

        $item = $request->user()->cart()->firstOrCreate([])->items()->where('product_id', $product->id)->firstOrFail();
        $item->delete();
        return back()->with('success', 'Item removed from your cart.');
    }
}
