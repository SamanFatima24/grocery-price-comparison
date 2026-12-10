<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A store managed by a store owner (no scraper), with ILLUSTRATIVE prices, so the
 * store-owner module and the comparison can be demonstrated. Prices are clearly
 * labelled as sample data on the website.
 */
class DemoStoreSeeder extends Seeder
{
    /** Products the demo store always has (from the proposal's example and common staples). */
    private const BASICS = [
        ['Sugar & Salt', 'Demo Mart Sugar 1kg', 150],
        ['Sugar & Salt', 'Demo Mart Iodized Salt 800g', 60],
        ['Rice', 'Demo Mart Basmati Rice 1kg', 420],
        ['Flour & Atta', 'Demo Mart Chakki Atta 5kg', 780],
        ['Pulses & Beans', 'Demo Mart Daal Chana 1kg', 330],
        ['Milk & Dairy', 'Demo Mart Fresh Milk 1L', 220],
    ];

    public function run(): void
    {
        $owner = User::where('email', 'owner@grocery.test')->first();

        $store = Store::updateOrCreate(['slug' => 'demo-mart'], [
            'owner_id' => $owner?->id,
            'store_name' => 'Demo Mart',
            'address' => 'Sample store for demonstration — prices are illustrative',
            'contact' => '0300-0000000',
            'scraper' => null,
        ]);

        foreach (self::BASICS as [$category, $name, $price]) {
            $product = Product::firstOrCreate(['product_name' => $name], [
                'category_id' => Category::where('category_name', $category)->value('id'),
            ]);
            StoreProduct::updateOrCreate(
                ['store_id' => $store->id, 'product_id' => $product->id],
                ['price' => $price, 'availability' => true, 'source' => 'manual']
            );
        }

        // Also list a selection of products that scraped stores sell, with sample prices
        // a few percent above/below theirs, so customers can see a comparison.
        $products = Product::whereHas('storeProducts', fn ($q) => $q->where('source', 'scraper'))
            ->withMin('storeProducts as min_price', 'price')
            ->orderBy('id')
            ->get()
            ->groupBy('category_id')
            ->flatMap(fn ($group) => $group->take(8));

        foreach ($products as $i => $product) {
            $factor = [0.96, 1.03, 0.98, 1.05, 1.0, 0.94, 1.02][$i % 7];
            StoreProduct::updateOrCreate(
                ['store_id' => $store->id, 'product_id' => $product->id],
                [
                    'price' => max(10, round($product->min_price * $factor / 5) * 5),
                    'availability' => $i % 11 !== 0,
                    'source' => 'manual',
                ]
            );
        }
    }
}
