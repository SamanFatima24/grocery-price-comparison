@extends('layouts.app')
@section('title', $store->exists ? 'Edit store' : 'Add store')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <form method="post" action="{{ $store->exists ? route('owner.store.update', $store) : route('owner.store.store') }}" class="card shadow-sm">
            @csrf
            @if($store->exists) @method('PUT') @endif
            <div class="card-body">
                <h1 class="h4 mb-3">{{ $store->exists ? 'Edit store details' : 'Add your store' }}</h1>
                <div class="mb-3"><label class="form-label" for="store_name">Store name</label>
                    <input class="form-control" id="store_name" name="store_name" value="{{ old('store_name', $store->store_name) }}" required maxlength="150"></div>
                <div class="mb-3"><label class="form-label" for="address">Address</label>
                    <input class="form-control" id="address" name="address" value="{{ old('address', $store->address) }}" maxlength="255"></div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6"><label class="form-label" for="contact">Contact number</label>
                        <input class="form-control" id="contact" name="contact" value="{{ old('contact', $store->contact) }}" maxlength="50"></div>
                    <div class="col-sm-6"><label class="form-label" for="website">Website <span class="small text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="website" name="website" value="{{ old('website', $store->website) }}" placeholder="https://"></div>
                </div>
                <button class="btn btn-brand">Save</button>
                <a href="{{ route('owner.dashboard') }}" class="btn btn-link">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
