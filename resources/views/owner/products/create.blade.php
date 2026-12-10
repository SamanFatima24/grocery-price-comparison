@extends('layouts.app')
@section('title', 'Add product')

@section('content')
<a href="{{ route('owner.products.index', $store) }}" class="small"><i class="bi bi-arrow-left"></i> Back to products</a>
<h1 class="h4 mb-3">Add a product to {{ $store->store_name }}</h1>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6">Option 1 — choose a product that is already in the system <span class="text-muted small">(recommended, so customers can compare)</span></h2>
                <form method="get" class="d-flex gap-2 mb-3">
                    <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search e.g. Dalda 1 L" aria-label="Search products">
                    <button class="btn btn-outline-secondary">Search</button>
                </form>
                <form method="post" action="{{ route('owner.products.store', $store) }}">
                    @csrf
                    <input type="hidden" name="mode" value="existing">
                    <div class="mb-3">
                        <label class="form-label" for="product_id">Product</label>
                        <select class="form-select" id="product_id" name="product_id" size="8" required>
                            @forelse($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->product_name }}</option>
                            @empty
                                <option disabled>No products found — try another search or add a new product.</option>
                            @endforelse
                        </select>
                        <div class="form-text">Showing up to 50 results.</div>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-sm-5"><label class="form-label" for="price1">Your price (Rs.)</label>
                            <input type="number" step="0.01" min="1" class="form-control" id="price1" name="price" required></div>
                        <div class="col-sm-4"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="availability" value="1" id="av1" checked><label class="form-check-label" for="av1">In stock</label></div></div>
                        <div class="col-sm-3"><button class="btn btn-brand w-100">Add</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <form method="post" action="{{ route('owner.products.store', $store) }}" class="card shadow-sm">
            @csrf
            <input type="hidden" name="mode" value="new">
            <div class="card-body">
                <h2 class="h6">Option 2 — add a new product</h2>
                <div class="mb-3"><label class="form-label" for="product_name">Product name (include brand and size)</label>
                    <input class="form-control" id="product_name" name="product_name" value="{{ old('product_name') }}" maxlength="255" placeholder="e.g. Dalda Cooking Oil 1 Ltr" required></div>
                <div class="mb-3"><label class="form-label" for="category_id">Category</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Choose…</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->category_name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label" for="unit">Unit <span class="small text-muted">(optional — detected from the name)</span></label>
                    <input class="form-control" id="unit" name="unit" value="{{ old('unit') }}" maxlength="50" placeholder="1 L"></div>
                <div class="row g-2 align-items-end">
                    <div class="col-7"><label class="form-label" for="price2">Your price (Rs.)</label>
                        <input type="number" step="0.01" min="1" class="form-control" id="price2" name="price" required></div>
                    <div class="col-5"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="availability" value="1" id="av2" checked><label class="form-check-label" for="av2">In stock</label></div></div>
                </div>
                <button class="btn btn-brand mt-3 w-100">Create &amp; add</button>
            </div>
        </form>
    </div>
</div>
@endsection
