@extends('layouts.app')
@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
@include('admin._nav')
<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card shadow-sm">
            @csrf @if($product->exists) @method('PUT') @endif
            <div class="card-body">
                <h1 class="h5 mb-3">{{ $product->exists ? 'Edit product' : 'Add product' }}</h1>
                <div class="mb-3"><label class="form-label" for="product_name">Name</label><input class="form-control" id="product_name" name="product_name" value="{{ old('product_name', $product->product_name) }}" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label" for="category_id">Category</label>
                    <select class="form-select" id="category_id" name="category_id">
                        <option value="">— none —</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->category_name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label" for="unit">Unit</label><input class="form-control" id="unit" name="unit" value="{{ old('unit', $product->unit) }}" maxlength="50"></div>
                <div class="mb-3"><label class="form-label" for="image_url">Image URL</label><input type="url" class="form-control" id="image_url" name="image_url" value="{{ old('image_url', $product->image_url) }}"></div>
                @if($product->exists)<p class="small text-muted">Brand (detected): {{ $product->brand ?? '—' }} · matching key: <code>{{ $product->match_key }}</code></p>@endif
                <button class="btn btn-brand">Save</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-link">Cancel</a>
            </div>
        </form>
    </div>
    @if($product->exists)
        <div class="col-lg-6">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6">Store listings</h2>
                    <ul class="list-unstyled small mb-0">
                        @forelse($product->storeProducts as $listing)
                            <li class="mb-1">{{ $listing->store->store_name }}: <strong>{{ money($listing->price) }}</strong>
                                <span class="text-muted">({{ $listing->source }}@if($listing->source_name), “{{ $listing->source_name }}”@endif)</span></li>
                        @empty <li class="text-muted">None</li> @endforelse
                    </ul>
                </div>
            </div>
            <form method="post" action="{{ route('admin.products.merge', $product) }}" class="card shadow-sm" onsubmit="return confirm('Merge the selected product into this one? The other product will be deleted.')">
                @csrf
                <div class="card-body">
                    <h2 class="h6"><i class="bi bi-intersect"></i> Merge a duplicate into this product</h2>
                    <p class="small text-muted">If two stores sell the same item but it appears as two products, merge them so their prices are compared. The link is remembered for future scrapes.</p>
                    <select class="form-select mb-2" name="duplicate_id" required aria-label="Duplicate product">
                        <option value="">Choose the duplicate…</option>
                        @foreach($mergeCandidates as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->product_name }} (#{{ $candidate->id }})</option>@endforeach
                    </select>
                    <button class="btn btn-outline-brand btn-sm">Merge</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
