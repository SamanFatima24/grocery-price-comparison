@extends('layouts.app')
@section('title', 'My store')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Store owner dashboard</h1>
    <a href="{{ route('owner.store.create') }}" class="btn btn-sm btn-outline-brand"><i class="bi bi-plus-lg"></i> Add another store</a>
</div>

<div class="row g-3 mb-4">
    @foreach($stores as $store)
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h2 class="h5">{{ $store->store_name }}</h2>
                        @unless($store->is_active)<span class="badge text-bg-secondary align-self-start">Hidden by admin</span>@endunless
                    </div>
                    <p class="small text-muted mb-2">{{ $store->address }} @if($store->contact)· {{ $store->contact }}@endif</p>
                    <div class="row text-center g-2 mb-3">
                        <div class="col"><div class="mini-stat"><div class="fw-bold fs-5">{{ $store->products_count }}</div><div class="small text-muted">products</div></div></div>
                        <div class="col"><div class="mini-stat"><div class="fw-bold fs-5">{{ $store->available_count }}</div><div class="small text-muted">in stock</div></div></div>
                        <div class="col"><div class="mini-stat"><div class="fw-bold small">{{ $store->last_updated ? \Illuminate\Support\Carbon::parse($store->last_updated)->format('d M Y') : '—' }}</div><div class="small text-muted">last update</div></div></div>
                    </div>
                    @if($store->isScraped())
                        <div class="alert alert-info small py-2"><i class="bi bi-globe2"></i> This store's prices are refreshed automatically from its website; manual changes may be overwritten by the next scrape.</div>
                    @endif
                    <a href="{{ route('owner.products.index', $store) }}" class="btn btn-brand btn-sm"><i class="bi bi-tags"></i> Manage products &amp; prices</a>
                    <a href="{{ route('owner.store.edit', $store) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Store details</a>
                    <a href="{{ route('stores.show', $store) }}" class="btn btn-link btn-sm">Public page</a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<h2 class="h5">Customer price reports on your products</h2>
<div class="card shadow-sm">
    <ul class="list-group list-group-flush">
        @forelse($reports as $report)
            <li class="list-group-item">
                <div class="d-flex justify-content-between">
                    <strong>{{ $report->storeProduct->product->product_name }}</strong>
                    <span class="small text-muted">{{ $report->created_at->diffForHumans() }}</span>
                </div>
                <div class="small">Listed at {{ money($report->storeProduct->price) }} @if($report->reported_price)· customer saw {{ money($report->reported_price) }}@endif</div>
                <div class="small text-muted">“{{ $report->description }}”</div>
                <a href="{{ route('owner.products.edit', $report->storeProduct) }}" class="small">Update this price</a>
            </li>
        @empty
            <li class="list-group-item text-muted small">No pending reports. 🎉</li>
        @endforelse
    </ul>
</div>
@endsection
