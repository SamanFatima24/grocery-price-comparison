@extends('layouts.app')
@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
@include('admin._nav')
<div class="row justify-content-center"><div class="col-md-6">
<form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card shadow-sm">
    @csrf @if($category->exists) @method('PUT') @endif
    <div class="card-body">
        <h1 class="h5 mb-3">{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>
        <div class="mb-3"><label class="form-label" for="category_name">Name</label><input class="form-control" id="category_name" name="category_name" value="{{ old('category_name', $category->category_name) }}" required maxlength="100"></div>
        <div class="mb-3"><label class="form-label" for="icon">Icon <span class="small text-muted">(Bootstrap Icons class, e.g. <code>bi-basket</code>)</span></label>
            <input class="form-control" id="icon" name="icon" value="{{ old('icon', $category->icon) }}" maxlength="50" pattern="bi-[a-z0-9-]+"></div>
        <button class="btn btn-brand">Save</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Cancel</a>
    </div>
</form>
</div></div>
@endsection
