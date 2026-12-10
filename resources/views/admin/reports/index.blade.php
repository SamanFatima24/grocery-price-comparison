@extends('layouts.app')
@section('title', 'Price reports')

@section('content')
@include('admin._nav')
<ul class="nav nav-tabs mb-3">
    @foreach(['pending', 'resolved', 'rejected', 'all'] as $tab)
        <li class="nav-item"><a class="nav-link @if($status === $tab) active @endif" href="{{ route('admin.reports.index', ['status' => $tab]) }}">{{ ucfirst($tab) }}</a></li>
    @endforeach
</ul>
@forelse($reports as $report)
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <a href="{{ route('products.show', $report->storeProduct->product) }}" class="fw-semibold">{{ $report->storeProduct->product->product_name }}</a>
                    at {{ $report->storeProduct->store->store_name }} — listed <strong>{{ money($report->storeProduct->price) }}</strong>
                    @if($report->reported_price) · customer saw <strong>{{ money($report->reported_price) }}</strong>@endif
                </div>
                <div class="small text-muted">{{ $report->user->name }} · {{ $report->created_at->format('d M Y, h:i A') }} @include('partials.report-status', ['status' => $report->status])</div>
            </div>
            <p class="mb-2 mt-1">“{{ $report->description }}”</p>
            <form method="post" action="{{ route('admin.reports.update', $report) }}" class="row g-2 align-items-end">
                @csrf @method('PATCH')
                <div class="col-md-2"><label class="form-label small mb-0" for="status{{ $report->id }}">Status</label>
                    <select class="form-select form-select-sm" id="status{{ $report->id }}" name="status">
                        @foreach(\App\Models\PriceReport::STATUSES as $s)<option value="{{ $s }}" @selected($report->status === $s)>{{ ucfirst($s) }}</option>@endforeach
                    </select></div>
                <div class="col-md-2"><label class="form-label small mb-0" for="cp{{ $report->id }}">Correct price to</label>
                    <input type="number" step="0.01" min="1" class="form-control form-control-sm" id="cp{{ $report->id }}" name="corrected_price" placeholder="optional"></div>
                <div class="col-md-6"><label class="form-label small mb-0" for="note{{ $report->id }}">Note to customer</label>
                    <input class="form-control form-control-sm" id="note{{ $report->id }}" name="admin_note" value="{{ $report->admin_note }}" maxlength="1000"></div>
                <div class="col-md-2"><button class="btn btn-sm btn-brand w-100">Update</button></div>
            </form>
        </div>
    </div>
@empty
    <p class="text-muted">No {{ $status === 'all' ? '' : $status }} reports.</p>
@endforelse
{{ $reports->links() }}
@endsection
