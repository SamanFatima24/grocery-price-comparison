<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PriceReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');
        $reports = PriceReport::with(['user', 'storeProduct.product', 'storeProduct.store'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', compact('reports', 'status'));
    }

    public function update(Request $request, PriceReport $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(PriceReport::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'corrected_price' => ['nullable', 'numeric', 'min:1', 'max:1000000'],
        ]);

        if (! empty($data['corrected_price'])) {
            $report->storeProduct->update(['price' => $data['corrected_price'], 'source' => 'manual']);
            $report->storeProduct->touch();
        }
        $report->update(['status' => $data['status'], 'admin_note' => $data['admin_note'] ?? null]);

        return back()->with('success', 'Report updated.');
    }
}
