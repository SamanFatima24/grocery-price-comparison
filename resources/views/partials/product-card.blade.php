<div class="card product-card h-100 shadow-sm">
    <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-reset">
        @include('partials.product-image', ['product' => $product])
    </a>
    <div class="card-body d-flex flex-column">
        <div class="small text-muted mb-1">{{ $product->category?->category_name }}</div>
        <a href="{{ route('products.show', $product) }}" class="product-title text-reset text-decoration-none fw-semibold mb-2">{{ $product->product_name }}</a>
        <div class="mt-auto">
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-5 fw-bold text-brand">{{ money($product->min_price) }}</span>
                @if(($product->offers_count ?? 0) > 1 && $product->max_price > $product->min_price)
                    <span class="small text-muted">– {{ money($product->max_price) }}</span>
                @endif
            </div>
            <div class="small">
                @if(($product->offers_count ?? 0) > 1)
                    <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-shop"></i> {{ $product->offers_count }} stores</span>
                    @if($product->max_price > $product->min_price)
                        <span class="text-success">save {{ money($product->max_price - $product->min_price) }}</span>
                    @endif
                @else
                    <span class="badge text-bg-light border"><i class="bi bi-shop"></i> 1 store</span>
                @endif
            </div>
        </div>
    </div>
</div>
