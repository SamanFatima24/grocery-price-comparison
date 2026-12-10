@extends('layouts.app')
@section('title', 'Update price')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <form method="post" action="{{ route('owner.products.update', $listing) }}" class="card shadow-sm">
            @csrf @method('PUT')
            <div class="card-body">
                <h1 class="h5">{{ $listing->product->product_name }}</h1>
                <p class="small text-muted">{{ $listing->store->store_name }} · last updated {{ $listing->updated_at->format('d M Y, h:i A') }}</p>
                <div class="mb-3"><label class="form-label" for="price">Price (Rs.)</label>
                    <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" value="{{ old('price', (float) $listing->price) }}" required></div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="availability" name="availability" value="1" @checked($listing->availability)>
                    <label class="form-check-label" for="availability">In stock</label>
                </div>
                <button class="btn btn-brand">Save</button>
                <a href="{{ route('owner.products.index', $listing->store) }}" class="btn btn-link">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
