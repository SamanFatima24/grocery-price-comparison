@extends('layouts.app')
@section('title', 'Products — '.$store->store_name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('owner.dashboard') }}" class="small"><i class="bi bi-arrow-left"></i> Dashboard</a>
        <h1 class="h4 mb-0">{{ $store->store_name }} — products &amp; prices</h1>
    </div>
    <div class="d-flex gap-2">
        <form class="d-flex" method="get"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Filter…" aria-label="Filter products"></form>
        <a href="{{ route('owner.products.create', $store) }}" class="btn btn-brand btn-sm text-nowrap"><i class="bi bi-plus-lg"></i> Add product</a>
    </div>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Category</th><th style="width: 11rem">Price (Rs.)</th><th>In stock</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            @forelse($listings as $listing)
                <tr>
                    <td><a href="{{ route('products.show', $listing->product) }}">{{ $listing->product->product_name }}</a></td>
                    <td class="small text-muted">{{ $listing->product->category?->category_name }}</td>
                    <td colspan="2">
                        <form method="post" action="{{ route('owner.products.update', $listing) }}" class="d-flex gap-2 align-items-center">
                            @csrf @method('PUT')
                            <input type="number" step="0.01" min="1" name="price" value="{{ (float) $listing->price }}" class="form-control form-control-sm" style="width: 8rem" aria-label="Price">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" name="availability" value="1" @checked($listing->availability) aria-label="In stock">
                            </div>
                            <button class="btn btn-sm btn-outline-brand">Save</button>
                        </form>
                    </td>
                    <td class="small text-muted">{{ $listing->updated_at->format('d M Y') }}</td>
                    <td class="text-end">
                        <form method="post" action="{{ route('owner.products.destroy', $listing) }}" onsubmit="return confirm('Remove this product from your store?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-link text-danger" title="Remove"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No products yet. <a href="{{ route('owner.products.create', $store) }}">Add your first product</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $listings->links() }}</div>
@endsection
