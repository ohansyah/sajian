<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        $products = [
            ['name' => 'Special Fried Rice',       'category' => 'todays-special',   'price' => 15000, 'cogs' => 8000,  'stock' => 30, 'daily_stock' => 20, 'description' => 'Fried rice with egg, shredded chicken, and prawn crackers'],

            ['name' => 'Fried Rice',               'category' => 'main-courses',   'price' => 12000, 'cogs' => 6000,  'stock' => 30, 'daily_stock' => 20, 'description' => 'Fried rice with sunny-side-up egg and crackers'],
            ['name' => 'Fried Noodles',            'category' => 'main-courses',   'price' => 12000, 'cogs' => 5500,  'stock' => 25, 'daily_stock' => 15, 'description' => 'Fried noodles with vegetables and egg'],
            ['name' => 'Boiled Noodles',           'category' => 'main-courses',   'price' => 12000, 'cogs' => 5500,  'stock' => 25, 'daily_stock' => 15, 'description' => 'Boiled noodles in broth with egg and vegetables'],
            ['name' => 'Smashed Fried Chicken',    'category' => 'main-courses',   'price' => 18000, 'cogs' => 10000, 'stock' => 20, 'daily_stock' => 15, 'description' => 'Crispy smashed fried chicken with chili sambal and steamed rice'],
            ['name' => 'Chicken Satay',            'category' => 'main-courses',   'price' => 20000, 'cogs' => 12000, 'stock' => 25, 'daily_stock' => 20, 'description' => '10 skewers of grilled chicken satay with peanut sauce and rice cakes'],
            ['name' => 'Chicken Soto',             'category' => 'main-courses',   'price' => 15000, 'cogs' => 8000,  'stock' => 20, 'daily_stock' => 12, 'description' => 'Yellow broth chicken soto with bean sprouts, cabbage, egg, and sambal'],
            ['name' => 'Crispy Fried Chicken',     'category' => 'main-courses',   'price' => 18000, 'cogs' => 10000, 'stock' => 20, 'daily_stock' => 15, 'description' => 'Crispy battered fried chicken with rice, fresh vegetables, and sambal'],

            ['name' => 'Iced Sweet Tea',           'category' => 'drinks',         'price' => 5000,  'cogs' => 2000,  'stock' => 50, 'daily_stock' => 40, 'description' => 'Refreshing cold sweet tea'],
            ['name' => 'Iced Orange Juice',        'category' => 'drinks',         'price' => 7000,  'cogs' => 3000,  'stock' => 40, 'daily_stock' => 30, 'description' => 'Freshly squeezed orange juice with ice'],
            ['name' => 'Hot Tea',                  'category' => 'drinks',         'price' => 4000,  'cogs' => 1500,  'stock' => 50, 'daily_stock' => 40, 'description' => 'Warm sweet tea'],
            ['name' => 'Black Coffee',             'category' => 'drinks',         'price' => 6000,  'cogs' => 3000,  'stock' => 30, 'daily_stock' => 20, 'description' => 'Authentic Indonesian black brewed coffee'],

            ['name' => 'Fried Tofu',               'category' => 'appetizers',     'price' => 8000,  'cogs' => 4000,  'stock' => 30, 'daily_stock' => 20, 'description' => 'Crispy fried tofu with sweet soy chili dip'],
            ['name' => 'Fried Tempeh',             'category' => 'appetizers',     'price' => 8000,  'cogs' => 3500,  'stock' => 30, 'daily_stock' => 20, 'description' => 'Crispy battered fried tempeh with sambal'],
            ['name' => 'Fried Banana',             'category' => 'appetizers',     'price' => 10000, 'cogs' => 5000,  'stock' => 25, 'daily_stock' => 15, 'description' => 'Crispy fried banana with cheese and chocolate'],
            ['name' => 'French Fries',             'category' => 'appetizers',     'price' => 12000, 'cogs' => 6000,  'stock' => 25, 'daily_stock' => 15, 'description' => 'Crispy french fries with sauce and mayonnaise'],

            ['name' => 'Chocolate Ice Cream',      'category' => 'desserts',       'price' => 8000,  'cogs' => 4000,  'stock' => 20, 'daily_stock' => 15, 'description' => 'Chocolate ice cream with wafer topping'],
            ['name' => 'Mung Bean Pudding',        'category' => 'desserts',       'price' => 7000,  'cogs' => 3000,  'stock' => 20, 'daily_stock' => 10, 'description' => 'Smooth mung bean pudding with coconut milk'],
        ];

        foreach ($products as $data) {
            $slug = Str::slug($data['name']);
            $imagePath = "products/{$slug}.png";
            $sourcePath = database_path("seeders/images/{$imagePath}");

            if (file_exists($sourcePath)) {
                Storage::disk('public')->put($imagePath, file_get_contents($sourcePath));
            }

            Product::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'image' => $imagePath,
                'category_id' => $categories[$data['category']]->id,
                'stock' => $data['stock'],
                'daily_stock' => $data['daily_stock'],
                'cogs' => $data['cogs'],
                'price' => $data['price'],
                'is_active' => true,
            ]);
        }
    }
}
