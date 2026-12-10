<?php

namespace App\Http\Controllers;

use App\Models\StoreProduct;
use Illuminate\Http\Request;

class PriceReportController extends Controller
{
    public function index(Request $request)
    {
        $reports = $request->user()->priceReports()
            ->with('storeProduct.product', 'storeProduct.store')
            ->latest()
            ->paginate(20);

        return view('reports.index', compact('reports'));
    }

    public function store(Request $request, StoreProduct $storeProduct)
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'reported_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $storeProduct->priceReports()->create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);

        return back()->with('success', 'Thank you! Your price report was sent to the administrator.');
    }
}
