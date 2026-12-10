@extends('layouts.app')
@section('title', 'Not found')
@section('content')
<div class="text-center py-5">
    <i class="bi bi-question-circle fs-1 text-brand"></i>
    <h1 class="h4 mt-2">Page not found</h1>
    <p class="text-muted">The page or product you are looking for does not exist.</p>
    <a href="{{ route('products.index') }}" class="btn btn-brand">Search products</a>
</div>
@endsection
