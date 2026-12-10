@extends('layouts.app')
@section('title', 'Stores')

@section('content')
@include('admin._nav')
<div class="d-flex justify-content-end mb-3"><a href="{{ route('admin.stores.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Add store</a></div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Store</th><th>Owner</th><th>Prices from</th><th class="text-end">Listings</th><th>Last scrape</th><th></th></tr></thead>
            <tbody>
            @foreach($stores as $store)
                @php $run = $store->scrapeRuns->first(); @endphp
                <tr>
                    <td><a href="{{ route('stores.show', $store) }}">{{ $store->store_name }}</a> @unless($store->is_active)<span class="badge text-bg-secondary">inactive</span>@endunless
                        <div class="small text-muted">{{ $store->address }}</div></td>
                    <td class="small">{{ $store->owner?->name ?? '—' }}</td>
                    <td class="small">{{ $store->isScraped() ? 'Scraper: '.$store->scraper : 'Manual entry' }}</td>
                    <td class="text-end">{{ number_format($store->store_products_count) }}</td>
                    <td class="small">@if($run)<a href="{{ route('admin.scrape-runs.show', $run) }}">{{ $run->created_at->diffForHumans() }}</a> @include('admin.scrape-runs._status', ['status' => $run->status])@else — @endif</td>
                    <td class="text-end text-nowrap">
                        @if($store->isScraped())
                            <form method="post" action="{{ route('admin.stores.scrape', $store) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-outline-brand" title="Scrape now"><i class="bi bi-arrow-repeat"></i></button></form>
                        @endif
                        <a href="{{ route('admin.stores.edit', $store) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="{{ route('admin.stores.destroy', $store) }}" class="d-inline" onsubmit="return confirm('Delete this store and all its prices?')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
