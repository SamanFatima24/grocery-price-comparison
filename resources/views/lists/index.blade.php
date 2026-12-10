@extends('layouts.app')
@section('title', 'Shopping lists')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <h1 class="h4 mb-3">My shopping lists</h1>
        @forelse($lists as $list)
            <a href="{{ route('lists.show', $list) }}" class="card shadow-sm mb-2 text-decoration-none text-reset list-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-semibold">{{ $list->list_name }}</div>
                        <div class="small text-muted">{{ $list->items_count }} {{ Str::plural('item', $list->items_count) }} · created {{ $list->created_at->format('d M Y') }}</div>
                    </div>
                    <div class="text-end">
                        @if($list->budget !== null)<div class="small text-muted">Budget</div><div class="fw-semibold">{{ money($list->budget) }}</div>@endif
                    </div>
                </div>
            </a>
        @empty
            <div class="text-center text-muted py-5 border rounded bg-white">
                <i class="bi bi-list-check fs-1"></i>
                <p class="mt-2 mb-0">You have no shopping lists yet. Create one, then add products from any product page.</p>
            </div>
        @endforelse
    </div>
    <div class="col-lg-4">
        <form method="post" action="{{ route('lists.store') }}" class="card shadow-sm">
            @csrf
            <div class="card-body">
                <h2 class="h6">New list</h2>
                <div class="mb-3"><label class="form-label" for="list_name">List name</label>
                    <input class="form-control" id="list_name" name="list_name" value="{{ old('list_name') }}" required maxlength="100" placeholder="e.g. Monthly groceries"></div>
                <div class="mb-3"><label class="form-label" for="budget">Budget <span class="text-muted small">(optional)</span></label>
                    <div class="input-group"><span class="input-group-text">Rs.</span>
                        <input type="number" class="form-control" id="budget" name="budget" min="0" step="1" value="{{ old('budget') }}" placeholder="15000"></div></div>
                <button class="btn btn-brand w-100"><i class="bi bi-plus-lg"></i> Create list</button>
            </div>
        </form>
    </div>
</div>
@endsection
