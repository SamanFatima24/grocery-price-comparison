@extends('layouts.app')
@section('title', 'Stores')

@section('content')
<h1 class="h4 mb-3">Participating stores</h1>
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
    @forelse($stores as $store)
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><a href="{{ route('stores.show', $store) }}" class="text-reset">{{ $store->store_name }}</a></h2>
                    @if($store->address)<p class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> {{ $store->address }}</p>@endif
                    @if($store->contact)<p class="small text-muted mb-2"><i class="bi bi-telephone"></i> {{ $store->contact }}</p>@endif
                    <p class="mb-1"><strong>{{ number_format($store->products_count) }}</strong> products available</p>
                    <p class="small text-muted mb-0">
                        @if($store->isScraped())
                            <i class="bi bi-globe2"></i> Prices collected from the store's website
                        @else
                            <i class="bi bi-person-check"></i> Prices entered by the store owner
                        @endif
                        @if($store->last_updated) · updated {{ \Illuminate\Support\Carbon::parse($store->last_updated)->diffForHumans() }}@endif
                    </p>
                </div>
                <div class="card-footer bg-white border-0 pb-3">
                    <a href="{{ route('stores.show', $store) }}" class="btn btn-sm btn-outline-brand">View products</a>
                    @if($store->website)<a href="{{ $store->website }}" class="btn btn-sm btn-link" target="_blank" rel="noopener">Website <i class="bi bi-box-arrow-up-right"></i></a>@endif
                </div>
            </div>
        </div>
    @empty
        <p class="text-muted">No stores yet.</p>
    @endforelse
</div>
@endsection
