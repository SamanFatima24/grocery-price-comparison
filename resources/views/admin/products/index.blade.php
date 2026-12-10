@extends('layouts.app')
@section('title', 'Products')

@section('content')
@include('admin._nav')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form class="d-flex gap-2" method="get">
        <input type="search" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Search products" aria-label="Search products">
        <select name="category" class="form-select form-select-sm" aria-label="Category">
            <option value="">All categories</option>
            @foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->category_name }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Add product</a>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Category</th><th>Size</th><th class="text-end">Store listings</th><th></th></tr></thead>
            <tbody>
            @foreach($products as $product)
                <tr>
                    <td><a href="{{ route('products.show', $product) }}">{{ $product->product_name }}</a></td>
                    <td class="small">{{ $product->category?->category_name ?? '—' }}</td>
                    <td class="small">{{ $product->unit }}</td>
                    <td class="text-end">{{ $product->store_products_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="{{ route('admin.products.destroy', $product) }}" class="d-inline" onsubmit="return confirm('Delete this product and all its prices?')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
