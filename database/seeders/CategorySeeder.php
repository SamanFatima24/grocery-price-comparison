<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Rice' => 'bi-basket',
        'Flour & Atta' => 'bi-bag',
        'Cooking Oil & Ghee' => 'bi-droplet',
        'Sugar & Salt' => 'bi-box',
        'Pulses & Beans' => 'bi-grid-3x3-gap',
        'Spices & Masala' => 'bi-fire',
        'Tea & Coffee' => 'bi-cup-hot',
        'Milk & Dairy' => 'bi-cup-straw',
        'Bread, Eggs & Breakfast' => 'bi-egg-fried',
        'Biscuits & Snacks' => 'bi-cookie',
        'Beverages' => 'bi-cup',
        'Sauces & Pickles' => 'bi-droplet-half',
        'Noodles & Pasta' => 'bi-egg',
        'Household & Laundry' => 'bi-house',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $icon) {
            Category::updateOrCreate(['category_name' => $name], ['slug' => Str::slug($name), 'icon' => $icon]);
        }
    }
}
