<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_and_clear_a_product_category(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Groceries', 'slug' => 'groceries', 'is_active' => true]);
        $product = Product::create(['name' => 'Rice', 'slug' => 'rice', 'price' => 50, 'stock' => 3, 'is_active' => true]);

        $this->actingAs($admin, 'admin')->get(route('admin.products.index'))->assertOk()
            ->assertSee('Category for Rice')->assertSee('Groceries');
        $this->actingAs($admin, 'admin')->patch(route('admin.products.category', $product), ['category_id' => $category->id])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id, 'name' => 'Rice', 'stock' => 3]);
        $this->actingAs($admin, 'admin')->patch(route('admin.products.category', $product), ['category_id' => null])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => null]);
    }

    public function test_category_update_rejects_invalid_categories_and_guests(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
        $product = Product::create(['name' => 'Rice', 'slug' => 'rice', 'price' => 50, 'stock' => 3, 'is_active' => true]);

        $this->patch(route('admin.products.category', $product), ['category_id' => 999])->assertRedirect(route('admin.login'));
        $this->actingAs($admin, 'admin')->patch(route('admin.products.category', $product), ['category_id' => 999])->assertSessionHasErrors('category_id');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => null]);
    }

    public function test_category_update_returns_json_for_inline_saving(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'super_admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Inactive', 'slug' => 'inactive', 'is_active' => false]);
        $product = Product::create(['name' => 'Rice', 'slug' => 'rice', 'price' => 50, 'stock' => 3, 'is_active' => true]);

        $this->actingAs($admin, 'admin')->patchJson(route('admin.products.category', $product), ['category_id' => $category->id])
            ->assertOk()->assertJson(['message' => 'Category saved.', 'category_active' => false]);
        $this->actingAs($admin, 'admin')->patchJson(route('admin.products.category', $product), ['category_id' => null])
            ->assertOk()->assertJson(['category_active' => null]);
        $this->actingAs($admin, 'admin')->patchJson(route('admin.products.category', $product), ['category_id' => 999])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }
}
