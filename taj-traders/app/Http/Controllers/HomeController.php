<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::active()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')->get();

        $featured = Product::active()->with('images', 'category')
            ->where('is_featured', true)->latest()->take(8)->get();

        if ($featured->isEmpty()) {
            $featured = Product::active()->with('images', 'category')->latest()->take(8)->get();
        }

        $shelfProducts = Product::active()->whereHas('images')->with('images')
            ->inRandomOrder()->take(6)->get();

        return view('home', compact('categories', 'featured', 'shelfProducts'));
    }
}
