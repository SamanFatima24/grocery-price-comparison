@extends('layouts.app')
@section('title', 'My price reports')

@section('content')
<h1 class="h4 mb-3">My price reports</h1>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Product</th><th>Store</th><th>Your note</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($reports as $report)
                <tr>
                    <td class="small">{{ $report->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('products.show', $report->storeProduct->product) }}">{{ $report->storeProduct->product->product_name }}</a></td>
                    <td>{{ $report->storeProduct->store->store_name }}</td>
                    <td class="small">{{ $report->description }} @if($report->reported_price)<br><span class="text-muted">Price seen: {{ money($report->reported_price) }}</span>@endif
                        @if($report->admin_note)<br><span class="text-brand">Admin: {{ $report->admin_note }}</span>@endif</td>
                    <td>@include('partials.report-status', ['status' => $report->status])</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">You have not reported any prices. Use the <i class="bi bi-flag"></i> button on a product page if a price looks wrong.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $reports->links() }}</div>
@endsection
