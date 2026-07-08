<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Main Courses',    'image' => 'categories/main-courses.png'],
            ['name' => 'Drinks',          'image' => 'categories/drinks.png'],
            ['name' => 'Appetizers',      'image' => 'categories/appetizers.png'],
            ['name' => 'Desserts',        'image' => 'categories/desserts.png'],
            ['name' => "Today's Special", 'image' => 'categories/todays-special.png'],
        ];

        foreach ($categories as $cat) {
            $sourcePath = database_path("seeders/images/{$cat['image']}");
            $destPath = $cat['image'];

            if (file_exists($sourcePath)) {
                Storage::disk('public')->put($destPath, file_get_contents($sourcePath));
            }

            Category::create([
                'name' => $cat['name'],
                'slug' => Str::slug($cat['name']),
                'image' => $cat['image'],
            ]);
        }
    }
}
