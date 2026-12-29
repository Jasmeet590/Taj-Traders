<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCardCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_customer_can_add_update_and_remove_from_product_card(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 2, 'is_active' => true]);
        $user = User::create(['name' => 'Customer', 'email' => 'buyer@example.com', 'password' => 'password123', 'is_active' => true]);
        $this->actingAs($user);
        $this->postJson(route('cart.add', $product), ['quantity' => 1])->assertOk()->assertJson(['quantity' => 1, 'cartCount' => 1]);
        $this->patchJson(route('cart.update', $product), ['quantity' => 2])->assertOk()->assertJson(['quantity' => 2, 'cartCount' => 2]);
        $this->postJson(route('cart.add', $product), ['quantity' => 1])->assertOk()->assertJson(['quantity' => 2, 'cartCount' => 2]);
        $this->get(route('shop.index'))->assertOk()->assertSee('data-quantity="2"', false);
        $this->deleteJson(route('cart.remove', $product))->assertOk()->assertJson(['quantity' => 0, 'cartCount' => 0]);
    }

    public function test_guest_cart_responses_preserve_quantities_and_cookie(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 2, 'is_active' => true]);
        $this->postJson(route('cart.add', $product), ['quantity' => 1])->assertOk()->assertJson(['quantity' => 1, 'cartCount' => 1])->assertCookie('taj_guest_cart');
        $this->withCredentials()->withCookie('taj_guest_cart', json_encode([$product->id => 1]));
        $this->patchJson(route('cart.update', $product), ['quantity' => 2])->assertOk()->assertJson(['quantity' => 2, 'cartCount' => 2]);
        $this->withCookie('taj_guest_cart', json_encode([$product->id => 2]));
        $this->get(route('shop.index'))->assertOk()->assertSee('data-quantity="2"', false);
        $this->deleteJson(route('cart.remove', $product))->assertOk()->assertJson(['quantity' => 0, 'cartCount' => 0]);
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 0, 'is_active' => true]);
        $this->postJson(route('cart.add', $product), ['quantity' => 1])->assertUnprocessable()->assertJsonPath('message', 'Sorry, this product is out of stock.');
    }
}
