<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\ScrapeRun;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'users' => User::count(),
            'customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'owners' => User::where('role', User::ROLE_STORE_OWNER)->count(),
            'stores' => Store::count(),
            'categories' => Category::count(),
            'products' => Product::count(),
            'compared' => Product::whereHas('offers', null, '>=', 2)->count(),
            'prices' => StoreProduct::count(),
            'pending_reports' => PriceReport::where('status', 'pending')->count(),
        ];

        $stores = Store::withCount('storeProducts')->with('owner')->orderBy('store_name')->get();
        $runs = ScrapeRun::with('store')->latest()->limit(5)->get();
        $reports = PriceReport::with(['user', 'storeProduct.product', 'storeProduct.store'])
            ->where('status', 'pending')->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'stores', 'runs', 'reports'));
    }
}
