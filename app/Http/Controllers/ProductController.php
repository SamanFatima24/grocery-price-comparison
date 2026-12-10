<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'store' => ['nullable', 'integer', 'exists:stores,id'],
            'sort' => ['nullable', 'in:relevance,price_asc,price_desc,name,stores'],
            'compared' => ['nullable', 'boolean'],
        ]);

        $query = Product::query()
            ->with('category')
            ->search($validated['q'] ?? null)
            ->whereHas('offers')
            ->withMin('offers as min_price', 'price')
            ->withMax('offers as max_price', 'price')
            ->withCount('offers')
            ->withMax('storeProducts as last_updated', 'updated_at');

        if (! empty($validated['category'])) {
            $query->where('category_id', $validated['category']);
        }
        if (! empty($validated['store'])) {
            $query->whereHas('offers', fn ($q) => $q->where('store_id', $validated['store']));
        }
        if (! empty($validated['compared'])) {
            $query->whereHas('offers', null, '>=', 2);
        }

        match ($validated['sort'] ?? 'relevance') {
            'price_asc' => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'name' => $query->orderBy('product_name'),
            default => $query->orderByDesc('offers_count')->orderBy('product_name'),
        };

        $products = $query->paginate(24)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('category_name')->get(),
            'stores' => Store::active()->orderBy('store_name')->get(),
            'filters' => $validated,
        ]);
    }

    public function show(Product $product)
    {
        $product->load('category');

        // All listings from active stores; available ones first, then cheapest first.
        $listings = $product->storeProducts()
            ->with('store')
            ->whereHas('store', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('availability')
            ->orderBy('price')
            ->get();

        $available = $listings->where('availability', true);
        $lowest = $available->min('price');
        $highest = $available->max('price');

        $similar = Product::where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->when($product->brand, fn ($q) => $q->where('brand', $product->brand))
            ->whereHas('offers')
            ->withMin('offers as min_price', 'price')
            ->withCount('offers')
            ->limit(6)
            ->get();

        $lists = auth()->user()?->shoppingLists()->orderBy('list_name')->get() ?? collect();

        return view('products.show', compact('product', 'listings', 'lowest', 'highest', 'similar', 'lists'));
    }
}
