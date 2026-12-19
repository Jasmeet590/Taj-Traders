<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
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

        match ($request->query('sort')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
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
