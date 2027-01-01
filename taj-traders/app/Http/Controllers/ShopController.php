<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\SitewideDiscount;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function suggestions(Request $request)
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($data['search'] ?? '');
        if (mb_strlen($search) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::active()->with('images')
            ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('short_description', 'like', "%{$search}%"))
            ->orderBy('name')->limit(6)->get();

        return response()->json(['products' => $products->map(fn ($product) => [
            'name' => $product->name,
            'price' => '₹'.number_format((float) $product->effective_price, 2),
            'url' => route('shop.show', $product),
            'image' => $product->thumbnail_url,
            'in_stock' => $product->stock > 0,
        ])]);
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,name'],
        ]);

        $query = Product::active()->with('images', 'category');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('short_description', 'like', "%{$search}%"));
        }

        $currentCategory = null;
        if ($slug = $request->query('category')) {
            $currentCategory = Category::active()->where('slug', $slug)->first();
            if ($currentCategory) {
                $query->where('category_id', $currentCategory->id);
            }
        }

        $sitewide = SitewideDiscount::forRequest();
        $time = now();
        $factor = $sitewide && $sitewide->isActiveAt($time) ? 10000 - $sitewide->basisPoints() : 10000;
        $priceOrder = 'CASE WHEN sale_price IS NOT NULL AND sale_price < price AND (sale_starts_at IS NULL OR sale_starts_at <= ?) AND (sale_ends_at IS NULL OR sale_ends_at > ?) THEN sale_price ELSE ROUND(price * ? / 10000.0, 2) END';
        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw($priceOrder.' ASC', [$time, $time, $factor]),
            'price_desc' => $query->orderByRaw($priceOrder.' DESC', [$time, $time, $factor]),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::active()->orderBy('name')->get(),
            'currentCategory' => $currentCategory,
            'search' => $search ?? '',
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active && (! $product->category || $product->category->is_active), 404);
        $product->load('images', 'category');

        $related = Product::active()->with('images')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)->take(4)->get();

        return view('shop.show', compact('product', 'related'));
    }
}
