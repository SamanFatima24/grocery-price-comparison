<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * Stores whose prices are collected by web scraping.
 * Run `php artisan prices:scrape` to fetch their current prices.
 */
class StoreSeeder extends Seeder
{
    public function run(): void
    {
        Store::updateOrCreate(['slug' => 'al-fatah'], [
            'store_name' => 'Al-Fatah',
            'address' => 'Online store (alfatah.pk) — branches in Lahore, Islamabad, Faisalabad and more',
            'website' => 'https://alfatah.pk',
            'scraper' => 'shopify',
            'scraper_config' => [
                'base_url' => 'https://alfatah.pk',
                'max_pages' => 10,
                'collections' => [
                    'Rice' => ['rice-price-in-pakistan'],
                    'Flour & Atta' => ['flour-price-in-pakistan'],
                    'Cooking Oil & Ghee' => ['oil-ghee'],
                    'Sugar & Salt' => ['sugar-price-in-pakistan'],
                    'Pulses & Beans' => ['pulses'],
                    'Spices & Masala' => ['spices'],
                    'Tea & Coffee' => ['tea-coffee'],
                    'Milk & Dairy' => ['milk-dairy-drinks', 'butter-margarine', 'yogurt-price-in-pakistan', 'cheese-cream', 'milk-powder-price-in-pakistan'],
                    'Bread, Eggs & Breakfast' => ['bread-buns-eggs', 'jams-spreads', 'cereal-price-in-pakistan', 'honey-price-in-pakistan'],
                    'Biscuits & Snacks' => ['biscuit-cookies', 'chips-savories'],
                    'Beverages' => ['drinks-beverages'],
                    'Sauces & Pickles' => ['condiments-sauces', 'pickles-preserves'],
                    'Noodles & Pasta' => ['noodles-price-in-pakistan'],
                    'Household & Laundry' => ['laundry-fabric-care', 'cleaning-products'],
                ],
            ],
        ]);

        Store::updateOrCreate(['slug' => 'naheed'], [
            'store_name' => 'Naheed Supermarket',
            'address' => 'Online store (naheed.pk) — Karachi',
            'website' => 'https://www.naheed.pk',
            'scraper' => 'magento',
            'scraper_config' => [
                'base_url' => 'https://www.naheed.pk',
                'max_pages' => 10,
                'categories' => [
                    'Rice' => ['groceries-pets/baking-cooking/rice'],
                    'Flour & Atta' => ['groceries-pets/baking-cooking/flours-meals'],
                    'Cooking Oil & Ghee' => ['groceries-pets/baking-cooking/cooking-oil'],
                    'Sugar & Salt' => ['groceries-pets/food-staples/sugar-salt'],
                    'Pulses & Beans' => ['groceries-pets/food-staples/beans-pulses'],
                    'Spices & Masala' => ['groceries-pets/food-staples/spices-recipes'],
                    'Tea & Coffee' => ['groceries-pets/beverages/tea-coffee'],
                    'Milk & Dairy' => ['groceries-pets/dairy/milk-dairy-drinks', 'groceries-pets/dairy/butter-margarine', 'groceries-pets/dairy/yoghurt', 'groceries-pets/dairy/cheese'],
                    'Bread, Eggs & Breakfast' => ['groceries-pets/bread-bakery/bread-buns', 'groceries-pets/breakfast/eggs', 'groceries-pets/breakfast/jams-spreads', 'groceries-pets/breakfast/cereals', 'groceries-pets/breakfast/honey'],
                    'Biscuits & Snacks' => ['groceries-pets/bread-bakery/biscuits', 'groceries-pets/chocolates-snacks/chips-crisps'],
                    'Beverages' => ['groceries-pets/beverages/juices', 'groceries-pets/beverages/soft-drinks-soda', 'groceries-pets/beverages/drinking-water'],
                    'Sauces & Pickles' => ['groceries-pets/food-staples/sauces-pickles'],
                    'Noodles & Pasta' => ['groceries-pets/food-staples/noodles-pasta'],
                    'Household & Laundry' => ['groceries-pets/laundry-household/laundry', 'groceries-pets/laundry-household/household-cleaners'],
                ],
            ],
        ]);
    }
}
