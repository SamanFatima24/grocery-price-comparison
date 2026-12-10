@extends('layouts.app')
@section('title', $store->exists ? 'Edit store' : 'Add store')

@section('content')
@include('admin._nav')
<form method="post" action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}" class="card shadow-sm">
    @csrf @if($store->exists) @method('PUT') @endif
    <div class="card-body">
        <h1 class="h5 mb-3">{{ $store->exists ? 'Edit '.$store->store_name : 'Add store' }}</h1>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="store_name">Store name</label><input class="form-control" id="store_name" name="store_name" value="{{ old('store_name', $store->store_name) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="owner_id">Owner (store owner account)</label>
                <select class="form-select" id="owner_id" name="owner_id">
                    <option value="">— none —</option>
                    @foreach($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id', $store->owner_id) == $owner->id)>{{ $owner->name }} ({{ $owner->email }})</option>@endforeach
                </select></div>
            <div class="col-md-6"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" value="{{ old('address', $store->address) }}"></div>
            <div class="col-md-3"><label class="form-label" for="contact">Contact</label><input class="form-control" id="contact" name="contact" value="{{ old('contact', $store->contact) }}"></div>
            <div class="col-md-3"><label class="form-label" for="website">Website</label><input type="url" class="form-control" id="website" name="website" value="{{ old('website', $store->website) }}"></div>
            <div class="col-12"><div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $store->is_active))>
                <label class="form-check-label" for="is_active">Active (visible to customers)</label></div></div>
        </div>

        <hr>
        <h2 class="h6"><i class="bi bi-globe2"></i> Web scraping</h2>
        <p class="small text-muted">Leave the scraper empty if the store owner enters prices manually. See the README for the configuration format of each driver.</p>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="scraper">Scraper driver</label>
                <select class="form-select" id="scraper" name="scraper">
                    <option value="">— none (manual prices) —</option>
                    @foreach($drivers as $driver)<option value="{{ $driver }}" @selected(old('scraper', $store->scraper) === $driver)>{{ $driver }}</option>@endforeach
                </select></div>
            <div class="col-md-9"><label class="form-label" for="scraper_config">Scraper configuration (JSON)</label>
                <textarea class="form-control font-monospace small" id="scraper_config" name="scraper_config" rows="14" spellcheck="false">{{ old('scraper_config', $configJson) }}</textarea></div>
        </div>
        <button class="btn btn-brand mt-3">Save</button>
        <a href="{{ route('admin.stores.index') }}" class="btn btn-link mt-3">Cancel</a>
    </div>
</form>
@endsection
