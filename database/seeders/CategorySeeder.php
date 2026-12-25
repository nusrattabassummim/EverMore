<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Electronics',
            'Mobile Phones & Accessories',
            'Computers & Laptops',
            'Fashion & Clothing',
            'Furniture',
            'Home Appliances',
            'Books & Stationery',
            'Sports & Fitness',
            'Vehicles & Accessories',
            'Others',
        ];

        foreach ($categories as $name) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}