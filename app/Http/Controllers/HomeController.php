<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('category_name')->get();

        // Products sold by 2+ stores with the biggest price difference = biggest savings.
        $topSavings = Product::query()
            ->whereHas('offers', null, '>=', 2)
            ->withMin('offers as min_price', 'price')
            ->withMax('offers as max_price', 'price')
            ->withCount('offers')
            ->get()
            ->sortByDesc(fn ($p) => $p->max_price - $p->min_price)
            ->take(8);

        $stats = [
            'products' => Product::count(),
            'stores' => Store::active()->count(),
            'prices' => StoreProduct::where('availability', true)->count(),
            'last_update' => StoreProduct::max('updated_at'),
        ];

        return view('home', compact('categories', 'topSavings', 'stats'));
    }
}
