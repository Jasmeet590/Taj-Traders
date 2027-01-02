<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
    }

    private function product(): Product
    {
        return Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => '100.00', 'stock' => 10, 'is_active' => true]);
    }

    public function test_admin_can_create_edit_and_remove_an_offer(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        $this->post(route('admin.discounts.store'), [])->assertRedirect(route('admin.login'));
        $this->actingAs($admin, 'admin')->post(route('admin.discounts.store'), ['product_id' => $product->id, 'sale_price' => '80.00', 'sale_starts_at' => '2027-01-01T10:00', 'sale_ends_at' => '2027-01-02T10:00'])->assertRedirect(route('admin.discounts.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'sale_price' => 80]);
        $this->get(route('admin.discounts.index'))->assertOk()->assertSee('Tea');
        $this->get(route('admin.discounts.edit', $product))->assertOk()->assertSee('80.00');
        $this->put(route('admin.discounts.update', $product), ['sale_price' => '70.00'])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'sale_price' => 70]);
        $this->delete(route('admin.discounts.destroy', $product))->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'sale_price' => null, 'sale_starts_at' => null]);
    }

    public function test_invalid_prices_and_schedules_are_rejected(): void
    {
        $product = $this->product();
        $this->actingAs($this->admin(), 'admin');
        $this->post(route('admin.discounts.store'), ['product_id' => $product->id, 'sale_price' => '100'])->assertSessionHasErrors('sale_price');
        $this->post(route('admin.discounts.store'), ['product_id' => $product->id, 'sale_price' => '-1'])->assertSessionHasErrors('sale_price');
        $this->post(route('admin.discounts.store'), ['product_id' => $product->id, 'sale_price' => '70.123'])->assertSessionHasErrors('sale_price');
        $this->post(route('admin.discounts.store'), ['product_id' => $product->id, 'sale_price' => '70', 'sale_starts_at' => '2027-01-02T10:00', 'sale_ends_at' => '2027-01-01T10:00'])->assertSessionHasErrors('sale_ends_at');
    }

    public function test_percentage_discount_applies_to_multiple_products_and_can_be_edited(): void
    {
        $first = $this->product();
        $second = Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'price' => '45.55', 'stock' => 2, 'is_active' => true]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.discounts.store'), ['product_ids' => [$first->id, $second->id], 'discount_type' => 'percentage', 'percentage' => '12.50'])
            ->assertRedirect(route('admin.discounts.index'));
        $this->assertSame('87.50', $first->fresh()->sale_price);
        $this->assertSame('39.86', $second->fresh()->sale_price);
        $this->put(route('admin.discounts.update', $first), ['discount_type' => 'percentage', 'percentage' => '100'])->assertRedirect();
        $this->assertSame('0.00', $first->fresh()->sale_price);
    }

    public function test_bulk_discount_validation_is_atomic(): void
    {
        $first = $this->product();
        $second = Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'price' => '50', 'stock' => 2, 'is_active' => true]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.discounts.store'), ['product_ids' => [$first->id, $second->id], 'discount_type' => 'price', 'sale_price' => '60'])->assertSessionHasErrors('sale_price');
        $this->assertNull($first->fresh()->sale_price);
        $this->assertNull($second->fresh()->sale_price);
        $this->post(route('admin.discounts.store'), ['product_ids' => [$first->id], 'discount_type' => 'percentage', 'percentage' => '0'])->assertSessionHasErrors('percentage');
        $this->post(route('admin.discounts.store'), ['discount_type' => 'percentage', 'percentage' => '10'])->assertSessionHasErrors('product_ids');
    }

    public function test_scheduled_offers_start_and_expire_at_exact_times(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 1)->setTime(9, 0));
        $product = $this->product();
        $product->update(['sale_price' => 80, 'sale_starts_at' => now()->addHour(), 'sale_ends_at' => now()->addHours(2)]);
        $this->assertSame('100.00', $product->effective_price);
        $this->travel(1)->hours();
        $this->assertSame('80.00', $product->effective_price);
        $this->get(route('shop.show', $product))->assertSee('₹80.00')->assertSee('₹100.00');
        $this->travel(1)->hours();
        $this->assertSame('100.00', $product->effective_price);
    }

    public function test_checkout_records_the_sale_price_and_rejects_changed_prices(): void
    {
        $product = $this->product();
        $product->update(['sale_price' => 80]);
        $user = User::create(['name' => 'Customer', 'email' => 'buyer@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $user->cart()->create([])->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user);
        $order = ['customer_name' => 'Customer', 'phone' => '9888775140', 'email' => 'buyer@example.com', 'address_line' => '123 Main Street', 'city' => 'Ludhiana', 'state' => 'Punjab', 'pincode' => '141001', 'payment_method' => 'cod'];

        $this->get(route('cart.index'))->assertSee('₹160.00');
        $this->get(route('checkout.show'))->assertSee('₹160.00');
        $product->update(['sale_price' => null]);
        $this->post(route('checkout.place'), $order)->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $product->update(['sale_price' => 80]);
        $this->get(route('checkout.show'))->assertSee('₹160.00');
        $this->post(route('checkout.place'), $order)->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total' => 160]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'price' => 80, 'quantity' => 2]);
    }

    public function test_guest_cart_search_and_price_sort_use_the_sale_price(): void
    {
        $product = $this->product();
        $product->update(['sale_price' => 40]);
        Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'price' => 60, 'stock' => 2, 'is_active' => true]);

        $this->getJson(route('shop.suggestions', ['search' => 'Tea']))->assertJsonPath('products.0.price', '₹40.00');
        $this->get(route('shop.index', ['sort' => 'price_asc']))->assertSeeInOrder(['Tea', 'Coffee']);
        $this->withCookie('taj_guest_cart', json_encode([$product->id => 2]))->get(route('cart.index'))->assertSee('₹80.00');
    }
}
