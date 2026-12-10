@extends('layouts.app')
@section('title', 'Products')

@section('content')
<div class="row g-4">
    <aside class="col-lg-3">
        <form method="get" action="{{ route('products.index') }}" class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6">Filter</h2>
                <div class="mb-3">
                    <label class="form-label small" for="q">Product name</label>
                    <input type="search" class="form-control" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="e.g. sugar 1kg">
                </div>
                <div class="mb-3">
                    <label class="form-label small" for="category">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->category_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small" for="store">Sold at</label>
                    <select class="form-select" id="store" name="store">
                        <option value="">Any store</option>
                        @foreach($stores as $store)
                            <option value="{{ $store->id }}" @selected(($filters['store'] ?? null) == $store->id)>{{ $store->store_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small" for="sort">Sort by</label>
                    <select class="form-select" id="sort" name="sort">
                        @foreach(['relevance' => 'Most stores first', 'price_asc' => 'Lowest price', 'price_desc' => 'Highest price', 'name' => 'Name (A–Z)'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'relevance') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="compared" name="compared" @checked(!empty($filters['compared']))>
                    <label class="form-check-label small" for="compared">Only products sold by 2+ stores</label>
                </div>
                <button class="btn btn-brand w-100"><i class="bi bi-funnel"></i> Apply</button>
                @if(array_filter($filters))
                    <a href="{{ route('products.index') }}" class="btn btn-link w-100 btn-sm">Clear filters</a>
                @endif
            </div>
        </form>
    </aside>
    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">
                @if(!empty($filters['q'])) Results for “{{ $filters['q'] }}” @else Products @endif
            </h1>
            <span class="text-muted small">{{ number_format($products->total()) }} found</span>
        </div>
        @if($products->isEmpty())
            <div class="text-center text-muted py-5">
                <i class="bi bi-search fs-1"></i>
                <p class="mt-2">No products match your search. Try a shorter name, e.g. “rice” instead of “basmati rice 5kg bag”.</p>
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
                @foreach($products as $product)
                    <div class="col">@include('partials.product-card', ['product' => $product])</div>
                @endforeach
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        @endif
    </section>
</div>
@endsection
