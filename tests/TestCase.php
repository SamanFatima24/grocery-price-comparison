<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function makeStore(string $name, array $attributes = []): Store
    {
        return Store::create($attributes + ['store_name' => $name, 'slug' => Str::slug($name)]);
    }

    protected function makeCategory(string $name = 'Sugar & Salt'): Category
    {
        return Category::firstOrCreate(['category_name' => $name], ['slug' => Str::slug($name)]);
    }

    protected function makeProduct(string $name, ?Category $category = null): Product
    {
        return Product::create(['product_name' => $name, 'category_id' => ($category ?? $this->makeCategory())->id]);
    }

    protected function listPrice(Store $store, Product $product, float $price, bool $available = true): StoreProduct
    {
        return StoreProduct::create([
            'store_id' => $store->id, 'product_id' => $product->id, 'price' => $price, 'availability' => $available,
        ]);
    }
}
