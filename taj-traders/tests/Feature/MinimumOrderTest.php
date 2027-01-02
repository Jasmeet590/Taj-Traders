<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinimumOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_update_minimum_and_values_are_validated(): void
    {
        $url = route('admin.dashboard.minimum-order');
        $this->put($url, ['minimum_order_amount' => '100'])->assertRedirect(route('admin.login'));
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertSee('Minimum order amount');
        $this->put($url, ['minimum_order_amount' => '-1'])->assertSessionHasErrors('minimum_order_amount');
        $this->put($url, ['minimum_order_amount' => '10.123'])->assertSessionHasErrors('minimum_order_amount');
        $this->put($url, ['minimum_order_amount' => '100.25'])->assertRedirect(route('admin.dashboard'));
        $this->assertSame('100.25', StoreSetting::findOrFail(1)->minimum_order_amount);
    }

    public function test_minimum_uses_discounted_subtotal_and_rechecks_at_order_placement(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => '100.00', 'sale_price' => '80.00', 'stock' => 4, 'is_active' => true]);
        $user = User::create(['name' => 'Customer', 'email' => 'buyer@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $user->cart()->create([])->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        StoreSetting::findOrFail(1)->update(['minimum_order_amount' => '80.01']);
        $this->actingAs($user)->get(route('cart.index'))->assertSee('Minimum order:')->assertSee('₹0.01');
        $this->get(route('checkout.show'))->assertRedirect(route('cart.index'));
        StoreSetting::findOrFail(1)->update(['minimum_order_amount' => '80.00']);
        $this->get(route('checkout.show'))->assertOk();
        StoreSetting::findOrFail(1)->update(['minimum_order_amount' => '80.01']);
        $order = ['customer_name' => 'Customer', 'phone' => '9888775140', 'email' => 'buyer@example.com', 'address_line' => '123 Main Street', 'city' => 'Ludhiana', 'state' => 'Punjab', 'pincode' => '141001', 'payment_method' => 'cod'];
        $this->post(route('checkout.place'), $order)->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        StoreSetting::findOrFail(1)->update(['minimum_order_amount' => '80.00']);
        $this->get(route('checkout.show'))->assertOk();
        $this->post(route('checkout.place'), $order)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_guest_cart_shows_remaining_amount(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 4, 'is_active' => true]);
        StoreSetting::findOrFail(1)->update(['minimum_order_amount' => 100]);
        $this->withCookie('taj_guest_cart', json_encode([$product->id => 1]))->get(route('cart.index'))->assertOk()->assertSee('₹50.00')->assertSee('Add ₹50.00 more');
    }
}
