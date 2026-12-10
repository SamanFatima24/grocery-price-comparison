@extends('layouts.app')
@section('title', 'Categories')

@section('content')
@include('admin._nav')
<div class="d-flex justify-content-end mb-3"><a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Add category</a></div>
<div class="card shadow-sm">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Category</th><th class="text-end">Products</th><th></th></tr></thead>
        <tbody>
        @foreach($categories as $category)
            <tr>
                <td><i class="bi {{ $category->icon ?? 'bi-tag' }} text-brand"></i> {{ $category->category_name }}</td>
                <td class="text-end">{{ number_format($category->products_count) }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Delete this category? Its products will become uncategorised.')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
