<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->user()->cart()->firstOrCreate([]);
        $cart->load('items.product.images');
        return view('shop.cart', ['cart' => $cart, 'items' => $cart->items, 'subtotal' => $cart->subtotal()]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);

        if ($product->stock < 1) {
            return back()->with('error', 'Sorry, this product is out of stock.');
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

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);

        $item->quantity = min($data['quantity'], max($item->product->stock, 1));
        $item->save();

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request, CartItem $item)
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
        $item->delete();
        return back()->with('success', 'Item removed from your cart.');
    }
}
