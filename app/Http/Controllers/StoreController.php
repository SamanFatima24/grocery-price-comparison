<?php

namespace App\Http\Controllers;

use App\Models\Store;

class StoreController extends Controller
{
    public function index()
    {
        $stores = Store::active()
            ->withCount(['storeProducts as products_count' => fn ($q) => $q->where('availability', true)])
            ->withMax('storeProducts as last_updated', 'updated_at')
            ->orderBy('store_name')
            ->get();

        return view('stores.index', compact('stores'));
    }

    public function show(Store $store)
    {
        abort_unless($store->is_active, 404);

        $listings = $store->storeProducts()
            ->with('product.category')
            ->where('availability', true)
            ->join('products', 'products.id', '=', 'store_products.product_id')
            ->orderBy('products.product_name')
            ->select('store_products.*')
            ->paginate(30);

        return view('stores.show', compact('store', 'listings'));
    }
}
