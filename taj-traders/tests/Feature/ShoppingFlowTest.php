<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_quantity_controls_and_checkout_order(): void
    {
        $user = User::create(['name' => 'Customer', 'email' => 'shopper@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 4, 'is_active' => true]);
        $cart = $user->cart()->create([]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user);

        $this->get(route('cart.index'))->assertOk()->assertSee('Items in your cart')->assertSee('Decrease quantity of Tea')->assertSee('Increase quantity of Tea');
        $this->patch(route('cart.update', $product), ['quantity' => 3])->assertRedirect();
        $this->get(route('checkout.show'))->assertOk()->assertSee('Delivery details')->assertSee('Cash on Delivery')->assertSee('₹150.00');
        $response = $this->post(route('checkout.place'), [
            'customer_name' => 'Customer', 'phone' => '9888775140', 'email' => 'shopper@example.com',
            'address_line' => '123 Main Street', 'city' => 'Ludhiana', 'state' => 'Punjab', 'pincode' => '141001', 'payment_method' => 'cod',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'payment_method' => 'cod', 'total' => 150]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_empty_cart_has_browse_link(): void
    {
        $this->get(route('cart.index'))->assertOk()->assertSee('Your cart is empty')->assertSee('Browse products');
    }
}
