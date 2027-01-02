<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCardCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_categories_have_links_and_stable_icons(): void
    {
        Category::create(['name' => 'Groceries', 'slug' => 'groceries', 'is_active' => true]);
        Category::create(['name' => 'Other goods', 'slug' => 'other-goods', 'is_active' => true]);
        $this->get(route('home'))->assertOk()->assertSee('category-tiles')->assertSee('bi-basket2')->assertSee('bi-grid')->assertSee('category=groceries');
    }

    public function test_homepage_category_grid_can_expand_when_there_are_more_than_eight_categories(): void
    {
        for ($i = 1; $i <= 9; $i++) {
            Category::create(['name' => "Category $i", 'slug' => "category-$i", 'is_active' => true]);
        }

        $this->get(route('home'))->assertOk()->assertSee('data-category-toggle')
            ->assertSee('data-category-extra')->assertSee('category=category-9');
    }

    public function test_homepage_uses_a_featured_product_in_the_hero(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 2, 'is_active' => true, 'is_featured' => true]);
        $product->images()->create(['path' => 'products/tea.webp']);
        $this->get(route('home'))->assertOk()->assertSee('Little things. Big everyday wins.')->assertSee('View Tea')->assertSeeInOrder(['Shop by category', 'Everyday favourites']);
    }

    public function test_homepage_has_a_fallback_when_there_are_no_product_photos(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('EVERYDAY ESSENTIALS');
    }

    public function test_shelf_includes_active_products_with_photos_even_when_not_featured(): void
    {
        $featured = Product::create(['name' => 'Featured Tea', 'slug' => 'featured-tea', 'price' => 50, 'stock' => 2, 'is_active' => true, 'is_featured' => true]);
        $featured->images()->create(['path' => 'products/tea.webp']);
        $other = Product::create(['name' => 'Shelf Rice', 'slug' => 'shelf-rice', 'price' => 80, 'stock' => 2, 'is_active' => true]);
        $other->images()->create(['path' => 'products/rice.webp']);
        $inactive = Product::create(['name' => 'Inactive Shelf Item', 'slug' => 'inactive-shelf-item', 'price' => 20, 'stock' => 2, 'is_active' => false]);
        $inactive->images()->create(['path' => 'products/inactive.webp']);

        $this->get(route('home'))->assertOk()->assertSee('View Featured Tea')->assertSee('View Shelf Rice')
            ->assertDontSee('View Inactive Shelf Item')->assertSee('data-shelf-previous')->assertSee('data-shelf-next');
    }

    public function test_homepage_shows_new_arrivals_and_nonempty_active_category_rows(): void
    {
        $category = Category::create(['name' => 'Pantry', 'slug' => 'pantry', 'is_active' => true]);
        $empty = Category::create(['name' => 'Empty category', 'slug' => 'empty-category', 'is_active' => true]);
        $inactive = Category::create(['name' => 'Hidden category', 'slug' => 'hidden-category', 'is_active' => false]);
        Product::create(['name' => 'Rice', 'slug' => 'rice', 'category_id' => $category->id, 'price' => 50, 'stock' => 3, 'is_active' => true]);
        Product::create(['name' => 'Hidden item', 'slug' => 'hidden-item', 'category_id' => $inactive->id, 'price' => 50, 'stock' => 3, 'is_active' => true]);

        $response = $this->get(route('home'))->assertOk()->assertSee('New arrivals')
            ->assertSee('category-row-'.$category->id)->assertSee('category=pantry')
            ->assertDontSee('category-row-'.$empty->id)->assertDontSee('Hidden item');
        $response->assertSee('data-add-url', false);
    }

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

    public function test_mobile_cart_bar_reflects_cart_count_on_browsing_pages_only(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 2, 'is_active' => true]);
        $cookie = json_encode([$product->id => 2]);

        $this->withCookie('taj_guest_cart', $cookie)->get(route('home'))->assertOk()
            ->assertSee('data-mobile-cart-bar', false)->assertSee('2 items')->assertSee('has-mobile-cart-bar');
        $this->withCookie('taj_guest_cart', $cookie)->get(route('shop.index'))->assertOk()->assertSee('data-mobile-cart-bar', false);
        $this->withCookie('taj_guest_cart', $cookie)->get(route('shop.show', $product))->assertOk()->assertDontSee('data-mobile-cart-bar', false);
        $this->withCookie('taj_guest_cart', $cookie)->get(route('cart.index'))->assertOk()->assertDontSee('data-mobile-cart-bar', false);
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 0, 'is_active' => true]);
        $this->postJson(route('cart.add', $product), ['quantity' => 1])->assertUnprocessable()->assertJsonPath('message', 'Sorry, this product is out of stock.');
    }

    public function test_product_detail_shows_purchase_controls_only_when_in_stock(): void
    {
        $product = Product::create(['name' => 'Tea', 'slug' => 'tea', 'price' => 50, 'stock' => 2, 'is_active' => true]);
        $this->get(route('shop.show', $product))->assertOk()->assertSee('has-sticky-purchase')->assertSee('product-purchase-mobile-price');
        $product->update(['stock' => 0]);
        $this->get(route('shop.show', $product))->assertOk()->assertDontSee('has-sticky-purchase')->assertDontSee('product-purchase-mobile-price');
    }
}
