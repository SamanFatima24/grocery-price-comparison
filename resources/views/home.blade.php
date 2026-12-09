@extends('layouts.app')

@section('content')
<section class="hero rounded-4 p-4 p-md-5 mb-4 text-white">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <h1 class="display-6 fw-bold">Compare grocery prices across stores in one place</h1>
            <p class="lead mb-4">Search a product, see every store's price side by side, and let us highlight the cheapest one. Build a shopping list and know your total before you leave home.</p>
            <form action="{{ route('products.index') }}" method="get" class="d-flex gap-2 hero-search">
                <input type="search" name="q" class="form-control form-control-lg" placeholder="e.g. basmati rice 5kg, sugar, cooking oil" aria-label="Search products" autofocus>
                <button class="btn btn-warning btn-lg px-4" type="submit"><i class="bi bi-search"></i> Search</button>
            </form>
            <div class="mt-3 small">
                Popular:
                @foreach(['Sugar', 'Basmati Rice', 'Cooking Oil', 'Atta', 'Milk', 'Tea'] as $term)
                    <a class="badge rounded-pill text-bg-light text-decoration-none me-1" href="{{ route('products.index', ['q' => $term]) }}">{{ $term }}</a>
                @endforeach
            </div>
        </div>
        <div class="col-lg-5">
            <div class="row g-3 text-center">
                <div class="col-6"><div class="stat-tile"><div class="fs-3 fw-bold">{{ number_format($stats['products']) }}</div><div class="small">products</div></div></div>
                <div class="col-6"><div class="stat-tile"><div class="fs-3 fw-bold">{{ $stats['stores'] }}</div><div class="small">stores</div></div></div>
                <div class="col-6"><div class="stat-tile"><div class="fs-3 fw-bold">{{ number_format($stats['prices']) }}</div><div class="small">live prices</div></div></div>
                <div class="col-6"><div class="stat-tile"><div class="fs-6 fw-bold">{{ $stats['last_update'] ? \Illuminate\Support\Carbon::parse($stats['last_update'])->diffForHumans() : '—' }}</div><div class="small">last price update</div></div></div>
            </div>
        </div>
    </div>
</section>

<h2 class="h4 mb-3">Shop by category</h2>
<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-7 g-3 mb-5">
    @foreach($categories as $category)
        <div class="col">
            <a href="{{ route('products.index', ['category' => $category->id]) }}" class="card category-tile h-100 text-decoration-none text-reset shadow-sm">
                <div class="card-body text-center">
                    <i class="bi {{ $category->icon ?? 'bi-tag' }} fs-2 text-brand"></i>
                    <div class="fw-semibold small mt-2">{{ $category->category_name }}</div>
                    <div class="text-muted small">{{ $category->products_count }} items</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

@if($topSavings->isNotEmpty())
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">Biggest price differences right now</h2>
        <a href="{{ route('products.index', ['compared' => 1]) }}" class="small">All compared products <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 mb-5">
        @foreach($topSavings as $product)
            <div class="col">@include('partials.product-card', ['product' => $product])</div>
        @endforeach
    </div>
@endif

<div class="row g-4 mb-2">
    @foreach([
        ['bi-search', 'Search', 'Find a product by name or browse a category.'],
        ['bi-bar-chart-line', 'Compare', 'See every store\'s price sorted from lowest to highest — the cheapest is highlighted.'],
        ['bi-list-check', 'Plan', 'Add products to a shopping list, set quantities and a budget.'],
        ['bi-wallet2', 'Save', 'See your estimated total, remaining budget and the cheapest store for the whole list.'],
    ] as [$icon, $title, $text])
        <div class="col-md-6 col-lg-3">
            <div class="d-flex gap-3">
                <i class="bi {{ $icon }} fs-2 text-brand"></i>
                <div><h3 class="h6 mb-1">{{ $title }}</h3><p class="small text-muted mb-0">{{ $text }}</p></div>
            </div>
        </div>
    @endforeach
</div>
@endsection
