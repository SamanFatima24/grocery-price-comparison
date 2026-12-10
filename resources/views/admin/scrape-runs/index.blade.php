@extends('layouts.app')
@section('title', 'Scraping')

@section('content')
@include('admin._nav')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6">Run a scraper</h2>
                @foreach($stores as $store)
                    <form method="post" action="{{ route('admin.stores.scrape', $store) }}" class="d-flex justify-content-between align-items-center border-bottom py-2">
                        @csrf
                        <span>{{ $store->store_name }}<br><span class="small text-muted">last: {{ $store->last_scraped_at?->diffForHumans() ?? 'never' }}</span></span>
                        <button class="btn btn-sm btn-outline-brand"><i class="bi bi-arrow-repeat"></i> Scrape</button>
                    </form>
                @endforeach
                <p class="small text-muted mt-3 mb-0">
                    Scrapes run in the background — keep <code>php artisan queue:work</code> running.
                    From the terminal: <code>php artisan prices:scrape</code>. Prices are refreshed automatically every night at 03:00 while <code>php artisan schedule:work</code> runs.
                </p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Started</th><th>Store</th><th>Status</th><th class="text-end">Items</th><th class="text-end">New</th><th class="text-end">Changed</th><th class="text-end">Gone</th><th></th></tr></thead>
                    <tbody>
                    @forelse($runs as $run)
                        <tr>
                            <td class="small">{{ $run->started_at?->format('d M Y, h:i A') }}</td>
                            <td>{{ $run->store->store_name }}</td>
                            <td>@include('admin.scrape-runs._status', ['status' => $run->status])</td>
                            <td class="text-end">{{ number_format($run->items_found) }}</td>
                            <td class="text-end">{{ number_format($run->products_created) }}</td>
                            <td class="text-end">{{ number_format($run->prices_changed) }}</td>
                            <td class="text-end">{{ number_format($run->marked_unavailable) }}</td>
                            <td><a href="{{ route('admin.scrape-runs.show', $run) }}" class="small">Log</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No scrape runs yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $runs->links() }}</div>
    </div>
</div>
@endsection
