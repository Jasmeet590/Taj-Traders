<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_only_include_visible_matching_products(): void
    {
        $hiddenCategory = Category::create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);
        Product::create(['name' => 'Green tea', 'slug' => 'green-tea', 'price' => 75, 'stock' => 2, 'is_active' => true]);
        Product::create(['name' => 'Hidden tea', 'slug' => 'hidden-tea', 'price' => 20, 'stock' => 1, 'is_active' => false]);
        Product::create(['name' => 'Other tea', 'slug' => 'other-tea', 'category_id' => $hiddenCategory->id, 'price' => 20, 'stock' => 1, 'is_active' => true]);

        $this->getJson(route('shop.suggestions', ['search' => 'tea']))->assertOk()
            ->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Green tea')
            ->assertJsonPath('products.0.price', '₹75.00')->assertJsonPath('products.0.in_stock', true);
        $this->getJson(route('shop.suggestions', ['search' => 't']))->assertOk()->assertJsonCount(0, 'products');
    }

    public function test_suggestions_are_limited_and_validate_input(): void
    {
        for ($i = 0; $i < 8; $i++) {
            Product::create(['name' => 'Tea '.$i, 'slug' => 'tea-'.$i, 'price' => 10, 'stock' => 0, 'is_active' => true]);
        }

        $this->getJson(route('shop.suggestions', ['search' => 'tea']))->assertOk()->assertJsonCount(6, 'products')
            ->assertJsonPath('products.0.in_stock', false);
        $this->getJson(route('shop.suggestions', ['search' => str_repeat('a', 101)]))->assertUnprocessable();
    }
}
