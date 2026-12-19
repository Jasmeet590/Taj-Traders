<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Test logins (change these before going live!) ----
        Admin::updateOrCreate(['email' => 'admin@tajtraders.test'], [
            'name' => 'Taj Admin',
            'password' => 'Admin@12345',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'customer@tajtraders.test'], [
            'name' => 'Test Customer',
            'phone' => '9876543210',
            'password' => 'Customer@123',
            'is_active' => true,
        ]);

        // ---- Sample catalogue ----
        $catalogue = [
            'Groceries' => [
                ['Basmati Rice 5 kg', 'Long-grain aged basmati, fluffy and fragrant.', 649, 40, true],
                ['Cold Pressed Mustard Oil 1 L', 'Kachi ghani mustard oil with a bold, pungent flavour.', 189, 60, true],
                ['Whole Wheat Atta 10 kg', 'Stone-ground chakki atta for soft rotis.', 435, 35, false],
                ['Assam Tea 500 g', 'Strong, malty CTC tea for everyday chai.', 245, 80, false],
            ],
            'Home & Kitchen' => [
                ['Stainless Steel Tiffin 3-Tier', 'Leak-proof insulated tiffin set for office or school.', 799, 25, true],
                ['Pressure Cooker 5 L', 'Induction-friendly aluminium cooker with safety valve.', 1499, 18, true],
                ['Non-Stick Tawa 28 cm', 'Even heating, easy-clean granite finish.', 549, 0, false],
            ],
            'Personal Care' => [
                ['Neem & Tulsi Soap (Pack of 4)', 'Gentle herbal bath soap for daily use.', 149, 120, false],
                ['Herbal Shampoo 340 ml', 'Reetha and amla shampoo for soft, strong hair.', 275, 50, true],
            ],
            'Stationery' => [
                ['A4 Notebook Pack (Set of 6)', '180-page ruled notebooks with sturdy covers.', 330, 70, false],
                ['Gel Pen Box (20 pcs)', 'Smooth-writing blue gel pens.', 199, 90, true],
            ],
        ];

        foreach ($catalogue as $catName => $products) {
            $cat = Category::firstOrCreate(
                ['slug' => Category::makeSlug($catName)],
                ['name' => $catName, 'description' => "Shop {$catName} at Taj Traders.", 'is_active' => true]
            );
            foreach ($products as [$name, $short, $price, $stock, $featured]) {
                Product::firstOrCreate(['slug' => Product::makeSlug($name)], [
                    'category_id' => $cat->id,
                    'name' => $name,
                    'short_description' => $short,
                    'description' => $short."\n\nSold and delivered by Taj Traders. Check the label on arrival; contact support within 48 hours for any issue with your order.",
                    'price' => $price,
                    'stock' => $stock,
                    'is_active' => true,
                    'is_featured' => $featured,
                ]);
            }
        }
    }
}
