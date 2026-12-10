@extends('layouts.app')
@section('title', 'Scrape run #'.$run->id)

@section('content')
@include('admin._nav')
<a href="{{ route('admin.scrape-runs.index') }}" class="small"><i class="bi bi-arrow-left"></i> All runs</a>
<h1 class="h5 mt-1">{{ $run->store->store_name }} — run #{{ $run->id }} @include('admin.scrape-runs._status', ['status' => $run->status])</h1>
<p class="small text-muted">
    {{ $run->started_at?->format('d M Y, h:i:s A') }} → {{ $run->finished_at?->format('h:i:s A') ?? 'still running' }}
    @if($run->finished_at) ({{ $run->started_at->diffForHumans($run->finished_at, true) }})@endif ·
    {{ number_format($run->items_found) }} items, {{ number_format($run->products_created) }} new products,
    {{ number_format($run->prices_changed) }} price changes, {{ number_format($run->marked_unavailable) }} marked unavailable
</p>
<pre class="bg-dark text-light p-3 rounded small scrape-log">{{ $run->log }}</pre>
@endsection
