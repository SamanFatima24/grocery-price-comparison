@extends('layouts.app')
@section('title', 'Access denied')
@section('content')
<div class="text-center py-5">
    <i class="bi bi-shield-lock fs-1 text-brand"></i>
    <h1 class="h4 mt-2">Access denied</h1>
    <p class="text-muted">{{ $exception->getMessage() ?: 'You do not have permission to view this page.' }}</p>
    <a href="{{ route('home') }}" class="btn btn-brand">Go to home page</a>
</div>
@endsection
