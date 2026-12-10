@extends('layouts.app')
@section('title', $store->store_name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">{{ $store->store_name }}</h1>
        <div class="small text-muted">
            @if($store->address)<i class="bi bi-geo-alt"></i> {{ $store->address }}@endif
            @if($store->contact) · <i class="bi bi-telephone"></i> {{ $store->contact }}@endif
        </div>
    </div>
    <a href="{{ route('products.index', ['store' => $store->id]) }}" class="btn btn-outline-brand btn-sm"><i class="bi bi-search"></i> Search this store</a>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Category</th><th class="text-end">Price</th><th>Updated</th></tr></thead>
            <tbody>
            @foreach($listings as $listing)
                <tr>
                    <td><a href="{{ route('products.show', $listing->product) }}">{{ $listing->product->product_name }}</a></td>
                    <td class="small text-muted">{{ $listing->product->category?->category_name }}</td>
                    <td class="text-end fw-semibold">{{ money($listing->price) }}</td>
                    <td class="small text-muted">{{ $listing->updated_at->format('d M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $listings->links() }}</div>
@endsection
