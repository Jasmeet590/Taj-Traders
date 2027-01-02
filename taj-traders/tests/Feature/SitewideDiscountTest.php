<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use App\Models\SitewideDiscount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitewideDiscountTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name = 'Tea', string $price = '100.00'): Product
    {
        return Product::create(['name' => $name, 'slug' => strtolower($name), 'price' => $price, 'stock' => 10, 'is_active' => true]);
    }

    public function test_admin_can_enable_schedule_and_disable_offer_with_validation(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 1, 'percentage' => 10])->assertRedirect(route('admin.login'));
        $this->actingAs($admin, 'admin')->get(route('admin.discounts.index'))->assertOk()->assertSee('Site-wide discount');
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 1, 'percentage' => '12.50', 'starts_at' => '2027-01-01T10:00', 'ends_at' => '2027-01-02T10:00'])->assertRedirect();
        $this->assertDatabaseHas('sitewide_discounts', ['id' => 1, 'enabled' => 1, 'percentage' => 12.5]);
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 1, 'percentage' => 0])->assertSessionHasErrors('percentage');
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 1, 'percentage' => 101])->assertSessionHasErrors('percentage');
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 1, 'percentage' => 5, 'starts_at' => '2027-01-02T10:00', 'ends_at' => '2027-01-01T10:00'])->assertSessionHasErrors('ends_at');
        $this->put(route('admin.discounts.sitewide'), ['enabled' => 0, 'percentage' => 12.5])->assertRedirect();
        $this->assertDatabaseHas('sitewide_discounts', ['id' => 1, 'enabled' => 0]);
    }

    public function test_product_specific_offer_takes_priority_only_while_active(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 1)->setTime(9, 0));
        $offer = SitewideDiscount::findOrFail(1);
        $offer->update(['enabled' => true, 'percentage' => 50, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(3)]);
        $product = $this->product();
        $product->update(['sale_price' => 80, 'sale_starts_at' => now()->addHours(2), 'sale_ends_at' => now()->addHours(4)]);
        $this->assertSame('100.00', $product->effective_price);
        $this->travel(1)->hours();
        $this->assertSame('50.00', $product->effective_price);
        $this->travel(1)->hours();
        $this->assertSame('80.00', $product->effective_price);
        $this->travel(1)->hours();
        $this->assertSame('80.00', $product->effective_price);
        $this->travel(1)->hours();
        $this->assertSame('100.00', $product->effective_price);
    }

    public function test_prices_round_to_paise_and_are_consistent_in_search_cart_and_sort(): void
    {
        SitewideDiscount::findOrFail(1)->update(['enabled' => true, 'percentage' => '10.00']);
        $tea = $this->product('Tea', '100.05');
        $tea->update(['sale_price' => '95.00']);
        $coffee = $this->product('Coffee', '100.00');
        $this->assertSame('95.00', $tea->effective_price);
        $this->assertSame('90.00', $coffee->effective_price);
        $tiny = $this->product('Tiny', '0.05');
        $this->assertSame('0.05', $tiny->effective_price);
        $this->getJson(route('shop.suggestions', ['search' => 'coffee']))->assertJsonPath('products.0.price', '₹90.00');
        $this->get(route('shop.index', ['sort' => 'price_asc']))->assertSeeInOrder(['Tiny', 'Coffee', 'Tea']);
        $this->withCookie('taj_guest_cart', json_encode([$tea->id => 1, $coffee->id => 1]))->get(route('cart.index'))->assertSee('₹185.00');
        $this->get(route('shop.show', $coffee))->assertSee('₹90.00')->assertSee('₹100.00');
    }

    public function test_checkout_rechecks_changed_sitewide_offer_and_records_price(): void
    {
        $product = $this->product();
        $offer = SitewideDiscount::findOrFail(1);
        $offer->update(['enabled' => true, 'percentage' => 10]);
        $user = User::create(['name' => 'Customer', 'email' => 'buyer@example.com', 'phone' => '9888775140', 'password' => 'password123', 'is_active' => true]);
        $user->cart()->create([])->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user);
        $order = ['customer_name' => 'Customer', 'phone' => '9888775140', 'email' => 'buyer@example.com', 'address_line' => '123 Main Street', 'city' => 'Ludhiana', 'state' => 'Punjab', 'pincode' => '141001', 'payment_method' => 'cod'];
        $this->get(route('checkout.show'))->assertSee('₹180.00');
        $offer->update(['percentage' => 20]);
        $this->post(route('checkout.place'), $order)->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->get(route('checkout.show'))->assertSee('₹160.00');
        $this->post(route('checkout.place'), $order)->assertRedirect();
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'price' => 80, 'quantity' => 2]);
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total' => 160]);
    }

    public function test_offer_supports_fractional_and_full_discounts(): void
    {
        $product = $this->product('Tea', '100.05');
        $offer = SitewideDiscount::findOrFail(1);
        $offer->update(['enabled' => true, 'percentage' => '99.99']);
        $this->assertSame('0.01', $product->effective_price);
        $offer->update(['percentage' => '100.00']);
        $this->assertSame('0.00', $product->effective_price);
        $offer->update(['enabled' => false]);
        $this->assertSame('100.05', $product->effective_price);
    }

    public function test_discount_badges_show_actual_savings_and_respect_offer_priority(): void
    {
        $product = $this->product();
        $this->get(route('shop.index'))->assertDontSee('% OFF');
        SitewideDiscount::findOrFail(1)->update(['enabled' => true, 'percentage' => 10]);
        $this->get(route('shop.index'))->assertSee('10% OFF');
        $this->get(route('shop.show', $product))->assertSee('10% OFF');
        $product->update(['sale_price' => '80.00']);
        $this->get(route('shop.index'))->assertSee('20% OFF');
        $this->get(route('shop.show', $product))->assertSee('20% OFF');
        $product->update(['sale_price' => '99.99']);
        $this->assertSame('0.01% OFF', $product->fresh()->discount_label);
        $product->update(['price' => '10000.00', 'sale_price' => '9999.99']);
        $this->assertSame('Less than 0.01% OFF', $product->fresh()->discount_label);
    }
}
