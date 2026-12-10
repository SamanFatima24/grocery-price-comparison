@extends('layouts.app')
@section('title', $product->product_name)

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
        @if($product->category)
            <li class="breadcrumb-item"><a href="{{ route('products.index', ['category' => $product->category_id]) }}">{{ $product->category->category_name }}</a></li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $product->product_name }}</li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-md-4 col-lg-3">
        <div class="card shadow-sm">
            @include('partials.product-image', ['product' => $product, 'class' => 'product-img-lg'])
        </div>
    </div>
    <div class="col-md-8 col-lg-9">
        <h1 class="h3">{{ $product->product_name }}</h1>
        <div class="text-muted mb-3">
            @if($product->brand) Brand: <strong>{{ $product->brand }}</strong> · @endif
            @if($product->unit) Size: <strong>{{ $product->unit }}</strong> · @endif
            {{ $product->category?->category_name ?? 'Uncategorised' }}
        </div>

        @if($lowest !== null)
            <div class="d-flex flex-wrap gap-3 mb-3">
                <div class="summary-box border-success">
                    <div class="small text-muted">Lowest price</div>
                    <div class="fs-3 fw-bold text-success">{{ money($lowest) }}</div>
                </div>
                @if($highest > $lowest)
                    <div class="summary-box">
                        <div class="small text-muted">Highest price</div>
                        <div class="fs-3 fw-bold">{{ money($highest) }}</div>
                    </div>
                    <div class="summary-box">
                        <div class="small text-muted">You save up to</div>
                        <div class="fs-3 fw-bold text-brand">{{ money($highest - $lowest) }}</div>
                        <div class="small text-muted">{{ round(($highest - $lowest) / $highest * 100) }}% cheaper</div>
                    </div>
                @endif
            </div>
        @endif

        @auth
            <form method="post" action="{{ route('list-items.quick-add') }}" class="row g-2 align-items-end mb-2">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div class="col-auto">
                    <label class="form-label small mb-0" for="quantity">Quantity</label>
                    <input type="number" min="1" max="999" value="1" class="form-control" id="quantity" name="quantity" style="width: 6rem">
                </div>
                @if($lists->count() > 1)
                    <div class="col-auto">
                        <label class="form-label small mb-0" for="list_id">List</label>
                        <select class="form-select" name="list_id" id="list_id">
                            @foreach($lists as $list)<option value="{{ $list->id }}">{{ $list->list_name }}</option>@endforeach
                        </select>
                    </div>
                @elseif($lists->count() === 1)
                    <input type="hidden" name="list_id" value="{{ $lists->first()->id }}">
                @endif
                <div class="col-auto">
                    <button class="btn btn-brand"><i class="bi bi-cart-plus"></i> Add to shopping list</button>
                </div>
            </form>
        @else
            <p class="small"><a href="{{ route('login') }}">Log in</a> to add this product to a shopping list.</p>
        @endauth
    </div>
</div>

<h2 class="h5 mt-4 mb-3">Price comparison <span class="text-muted small fw-normal">(lowest to highest)</span></h2>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0 comparison-table">
            <thead class="table-light">
                <tr>
                    <th>Store</th>
                    <th class="text-end">Price</th>
                    <th class="text-end d-none d-sm-table-cell">Difference</th>
                    <th>Availability</th>
                    <th>Last updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($listings as $listing)
                @php $isLowest = $listing->availability && (float) $listing->price === (float) $lowest; @endphp
                <tr class="@if($isLowest) table-success lowest-row @elseif(!$listing->availability) text-muted @endif">
                    <td>
                        <a href="{{ route('stores.show', $listing->store) }}" class="fw-semibold text-reset">{{ $listing->store->store_name }}</a>
                        @if($isLowest)<span class="badge bg-success ms-1"><i class="bi bi-trophy"></i> Lowest price</span>@endif
                        @if($listing->source === 'scraper')
                            <div class="small text-muted"><i class="bi bi-globe2"></i> from store website</div>
                        @else
                            <div class="small text-muted"><i class="bi bi-person-check"></i> entered by store</div>
                        @endif
                    </td>
                    <td class="text-end fs-5 fw-bold text-nowrap">{{ money($listing->price) }}</td>
                    <td class="text-end d-none d-sm-table-cell">
                        @if($listing->availability && $lowest !== null && $listing->price > $lowest)
                            <span class="text-danger">+{{ money($listing->price - $lowest) }}</span>
                        @elseif($isLowest)
                            <span class="text-success">—</span>
                        @endif
                    </td>
                    <td>
                        @if($listing->availability)
                            <span class="badge bg-success-subtle text-success-emphasis">In stock</span>
                        @else
                            <span class="badge text-bg-secondary">Not available</span>
                        @endif
                    </td>
                    <td class="small" title="{{ $listing->updated_at->format('d M Y, h:i A') }}">
                        {{ $listing->updated_at->format('d M Y') }}<br><span class="text-muted">{{ $listing->updated_at->diffForHumans() }}</span>
                    </td>
                    <td class="text-end text-nowrap">
                        @if($listing->source_url)
                            <a href="{{ $listing->source_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm btn-outline-secondary" title="Open on store website"><i class="bi bi-box-arrow-up-right"></i></a>
                        @endif
                        @auth
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reportModal"
                                    data-action="{{ route('reports.store', $listing) }}" data-store="{{ $listing->store->store_name }}" data-price="{{ money($listing->price) }}"
                                    title="Report a wrong price"><i class="bi bi-flag"></i></button>
                        @endauth
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No store currently lists this product.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@if($listings->contains('source', 'manual') && $listings->contains(fn ($l) => str_contains((string) $l->store->address, 'illustrative')))
    <p class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Demo Mart is a sample store with illustrative prices.</p>
@endif

@if($similar->isNotEmpty())
    <h2 class="h5 mt-5 mb-3">Similar products</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
        @foreach($similar as $item)
            <div class="col">@include('partials.product-card', ['product' => $item])</div>
        @endforeach
    </div>
@endif

@auth
<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="reportForm">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="reportModalLabel">Report a price</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Listed at <strong data-field="store"></strong> for <strong data-field="price"></strong>. Tell the administrator what is wrong.</p>
                <div class="mb-3">
                    <label class="form-label" for="reported_price">Actual price you saw (optional)</label>
                    <div class="input-group"><span class="input-group-text">Rs.</span>
                        <input type="number" step="0.01" min="0" class="form-control" id="reported_price" name="reported_price"></div>
                </div>
                <div>
                    <label class="form-label" for="description">Details</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required minlength="5" maxlength="1000" placeholder="e.g. The shelf price at the Gulshan branch was Rs. 150 on 5 Dec."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger"><i class="bi bi-send"></i> Send report</button>
            </div>
        </form>
    </div>
</div>
@endauth
@endsection
