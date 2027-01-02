<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_cart_uses_the_product_thumbnail_for_guests_and_signed_in_customers(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/tea.jpg', 'test image');
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 4, 'is_active' => true]);
        $product->images()->create(['path' => 'products/tea.jpg']);
        $thumbnail = route('product-thumbnail', ['filename' => 'tea.jpg']);

        $this->withCookie('taj_guest_cart', json_encode([$product->id => 1]))->get(route('cart.index'))->assertOk()->assertSee($thumbnail);
        $user = User::create(['name' => 'Customer', 'email' => 'shopper@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $user->cart()->create([])->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->get(route('cart.index'))->assertOk()->assertSee($thumbnail);
        $this->get($thumbnail)->assertOk();
    }
}
