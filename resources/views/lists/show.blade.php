@extends('layouts.app')
@section('title', $list->list_name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('lists.index') }}" class="small"><i class="bi bi-arrow-left"></i> All lists</a>
        <h1 class="h4 mb-0">{{ $list->list_name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editList"><i class="bi bi-pencil"></i> Rename / budget</button>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        <form method="post" action="{{ route('lists.destroy', $list) }}" onsubmit="return confirm('Delete this list?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
        </form>
    </div>
</div>

<form method="post" action="{{ route('lists.update', $list) }}" class="collapse card card-body shadow-sm mb-3" id="editList">
    @csrf @method('PUT')
    <div class="row g-2 align-items-end">
        <div class="col-sm-6"><label class="form-label small" for="list_name">Name</label>
            <input class="form-control" id="list_name" name="list_name" value="{{ $list->list_name }}" required maxlength="100"></div>
        <div class="col-sm-4"><label class="form-label small" for="budget">Budget (Rs.)</label>
            <input type="number" class="form-control" id="budget" name="budget" min="0" value="{{ $list->budget !== null ? (float) $list->budget : '' }}"></div>
        <div class="col-sm-2"><button class="btn btn-brand w-100">Save</button></div>
    </div>
</form>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Product</th><th>Cheapest at</th><th class="text-end">Unit price</th><th style="width: 9rem">Qty</th><th class="text-end">Total</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse($summary['lines'] as $line)
                        @php $item = $line['item']; @endphp
                        <tr>
                            <td><a href="{{ route('products.show', $item->product) }}">{{ $item->product->product_name }}</a></td>
                            <td class="small">
                                @if($line['cheapest'])
                                    <span class="badge bg-success-subtle text-success-emphasis">{{ $line['cheapest']->store->store_name }}</span>
                                @else
                                    <span class="text-danger">Not available</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">{{ money($line['unit_price']) }}</td>
                            <td>
                                <form method="post" action="{{ route('list-items.update', $item) }}" class="d-flex gap-1 qty-form">
                                    @csrf @method('PATCH')
                                    <input type="number" class="form-control form-control-sm" name="quantity" min="1" max="999" value="{{ $item->quantity }}" aria-label="Quantity">
                                    <button class="btn btn-sm btn-outline-secondary" title="Update quantity"><i class="bi bi-check-lg"></i></button>
                                </form>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">{{ money($line['line_total']) }}</td>
                            <td class="text-end">
                                <form method="post" action="{{ route('list-items.destroy', $item) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger" title="Remove"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">
                            This list is empty. <a href="{{ route('products.index') }}">Search products</a> and press “Add to shopping list”.
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm mb-3 budget-card">
            <div class="card-body">
                <h2 class="h6"><i class="bi bi-calculator"></i> Budget calculator</h2>
                <div class="d-flex justify-content-between gap-3"><span>Estimated total<br><span class="small text-muted">cheapest store for each item</span></span><strong class="text-nowrap fs-5">{{ money($summary['best_total']) }}</strong></div>
                @if($summary['budget'] !== null)
                    <div class="d-flex justify-content-between"><span>Budget</span><span>{{ money($summary['budget']) }}</span></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fs-5 {{ $summary['over_budget'] ? 'text-danger' : 'text-success' }}">
                        <span>{{ $summary['over_budget'] ? 'Over budget by' : 'Remaining budget' }}</span>
                        <strong>{{ money(abs($summary['remaining'])) }}</strong>
                    </div>
                    @php $pct = $summary['budget'] > 0 ? min(100, round($summary['best_total'] / $summary['budget'] * 100)) : 100; @endphp
                    <div class="progress mt-2" role="progressbar" aria-label="Budget used" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $summary['over_budget'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $pct }}%">{{ $pct }}%</div>
                    </div>
                @else
                    <p class="small text-muted mt-2 mb-0">Set a budget (Rename / budget) to see how much you have left.</p>
                @endif
                @if($summary['unpriced_items'])
                    <p class="small text-warning mt-2 mb-0"><i class="bi bi-exclamation-triangle"></i> {{ $summary['unpriced_items'] }} item(s) are not available at any store and are not counted.</p>
                @endif
            </div>
        </div>

        @if($summary['stores']->isNotEmpty())
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6"><i class="bi bi-shop"></i> Buying everything at one store</h2>
                    <ul class="list-group list-group-flush">
                        @foreach($summary['stores'] as $row)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    {{ $row['store']->store_name }}
                                    @if($row['complete'] && $summary['cheapest_single_store'] && $row['store']->is($summary['cheapest_single_store']['store']))
                                        <span class="badge bg-success">Cheapest</span>
                                    @endif
                                    @if(!$row['complete'])<div class="small text-muted">missing {{ $row['missing'] }} item(s)</div>@endif
                                </div>
                                <span class="fw-semibold {{ $row['complete'] ? '' : 'text-muted' }}">{{ money($row['total']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
