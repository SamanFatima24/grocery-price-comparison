<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stores = $request->user()->stores()
            ->withCount([
                'storeProducts as products_count',
                'storeProducts as available_count' => fn ($q) => $q->where('availability', true),
            ])
            ->withMax('storeProducts as last_updated', 'updated_at')
            ->get();

        if ($stores->isEmpty()) {
            return redirect()->route('owner.store.create');
        }

        $reports = PriceReport::with(['storeProduct.product', 'storeProduct.store'])
            ->whereHas('storeProduct', fn ($q) => $q->whereIn('store_id', $stores->pluck('id')))
            ->where('status', 'pending')
            ->latest()
            ->limit(10)
            ->get();

        return view('owner.dashboard', compact('stores', 'reports'));
    }
}
