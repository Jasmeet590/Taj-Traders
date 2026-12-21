<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;

class GuestCart
{
    private const COOKIE = 'taj_guest_cart';
    private const DAYS = 30;
    private const MAX_PRODUCTS = 30;

    public function hasProductSlot(Request $request, int $productId): bool
    {
        $contents = $this->contents($request);

        return isset($contents[$productId]) || count($contents) < self::MAX_PRODUCTS;
    }

    /** @return array<int, int> */
    public function contents(Request $request): array
    {
        $raw = $request->cookie(self::COOKIE, []);
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return [];
        }

        $contents = [];
        foreach ($raw as $productId => $quantity) {
            if (count($contents) >= self::MAX_PRODUCTS) {
                break;
            }
            if (filter_var($productId, FILTER_VALIDATE_INT) && (int) $productId > 0
                && filter_var($quantity, FILTER_VALIDATE_INT) && (int) $quantity > 0) {
                $contents[(int) $productId] = min((int) $quantity, 100);
            }
        }

        return $contents;
    }

    /** @return Collection<int, CartItem> */
    public function items(Request $request): Collection
    {
        $contents = $this->contents($request);
        if ($contents === []) {
            return collect();
        }

        $products = Product::active()->whereIn('id', array_keys($contents))->get()->keyBy('id');
        $items = collect();
        $valid = [];

        foreach ($contents as $productId => $quantity) {
            $product = $products->get($productId);
            if (! $product || $product->stock < 1) {
                continue;
            }

            $quantity = min($quantity, $product->stock);
            $valid[$productId] = $quantity;
            $item = new CartItem(['quantity' => $quantity]);
            $item->setRelation('product', $product);
            $items->push($item);
        }

        if ($valid !== $contents) {
            $this->save($valid);
        }

        return $items;
    }

    public function count(Request $request): int
    {
        return array_sum($this->contents($request));
    }

    public function save(array $contents): void
    {
        $contents = array_slice($contents, 0, self::MAX_PRODUCTS, true);
        Cookie::queue(cookie(
            self::COOKIE,
            json_encode($contents, JSON_THROW_ON_ERROR),
            self::DAYS * 24 * 60,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'lax',
        ));
    }

    public function mergeIntoUser(Request $request, User $user): void
    {
        $contents = $this->contents($request);
        if ($contents !== []) {
            $products = Product::active()->whereIn('id', array_keys($contents))->get()->keyBy('id');
            $cart = $user->cart()->firstOrCreate([]);

            foreach ($contents as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product || $product->stock < 1) {
                    continue;
                }

                $item = $cart->items()->firstOrNew(['product_id' => $productId]);
                $item->quantity = min(($item->exists ? $item->quantity : 0) + $quantity, $product->stock);
                $item->save();
            }
        }

        Cookie::queue(Cookie::forget(self::COOKIE, '/'));
    }
}
