@if($product->image_url)
    <img src="{{ $product->image_url }}" alt="{{ $product->product_name }}" class="{{ $class ?? 'product-img' }}" loading="lazy"
         referrerpolicy="no-referrer" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'{{ $class ?? 'product-img' }} img-fallback',innerHTML:'<i class=\'bi bi-basket\'></i>'}))">
@else
    <div class="{{ $class ?? 'product-img' }} img-fallback"><i class="bi bi-basket"></i></div>
@endif
