@extends('layouts.app')
@section('title', 'Admin')

@section('content')
@include('admin._nav')
<div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
    @foreach([
        ['Users', $stats['users'], $stats['customers'].' customers · '.$stats['owners'].' owners', 'admin.users.index'],
        ['Stores', $stats['stores'], '', 'admin.stores.index'],
        ['Products', number_format($stats['products']), number_format($stats['compared']).' sold by 2+ stores', 'admin.products.index'],
        ['Pending reports', $stats['pending_reports'], number_format($stats['prices']).' prices in total', 'admin.reports.index'],
    ] as [$label, $value, $sub, $route])
        <div class="col">
            <a href="{{ route($route) }}" class="card shadow-sm text-decoration-none text-reset h-100">
                <div class="card-body">
                    <div class="small text-muted">{{ $label }}</div>
                    <div class="fs-3 fw-bold">{{ $value }}</div>
                    <div class="small text-muted">{{ $sub }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between"><strong>Stores</strong><a class="small" href="{{ route('admin.stores.create') }}">Add store</a></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Store</th><th>Prices from</th><th class="text-end">Products</th><th>Last scrape</th><th></th></tr></thead>
                    <tbody>
                    @foreach($stores as $store)
                        <tr>
                            <td>{{ $store->store_name }} @unless($store->is_active)<span class="badge text-bg-secondary">inactive</span>@endunless</td>
                            <td class="small">{{ $store->isScraped() ? 'Web scraper ('.$store->scraper.')' : 'Owner: '.($store->owner?->name ?? '—') }}</td>
                            <td class="text-end">{{ number_format($store->store_products_count) }}</td>
                            <td class="small">{{ $store->last_scraped_at?->diffForHumans() ?? '—' }}</td>
                            <td class="text-end">
                                @if($store->isScraped())
                                    <form method="post" action="{{ route('admin.stores.scrape', $store) }}">@csrf
                                        <button class="btn btn-sm btn-outline-brand text-nowrap"><i class="bi bi-arrow-repeat"></i> Scrape now</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between"><strong>Recent scrape runs</strong><a class="small" href="{{ route('admin.scrape-runs.index') }}">All</a></div>
            <ul class="list-group list-group-flush">
                @forelse($runs as $run)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('admin.scrape-runs.show', $run) }}">{{ $run->store->store_name }}</a> @include('admin.scrape-runs._status', ['status' => $run->status])</span>
                        <span class="small text-muted">{{ number_format($run->items_found) }} items · {{ $run->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">No scrapes yet. Run <code>php artisan prices:scrape</code>.</li>
                @endforelse
            </ul>
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between"><strong>Pending price reports</strong><a class="small" href="{{ route('admin.reports.index') }}">All</a></div>
            <ul class="list-group list-group-flush">
                @forelse($reports as $report)
                    <li class="list-group-item small">
                        <strong>{{ $report->storeProduct->product->product_name }}</strong> at {{ $report->storeProduct->store->store_name }}<br>
                        <span class="text-muted">“{{ Str::limit($report->description, 80) }}” — {{ $report->user->name }}</span>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Nothing to review.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
