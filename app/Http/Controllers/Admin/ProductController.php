<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShoppingListItem;
use App\Models\StoreProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->search($request->q)
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->withCount('storeProducts')
            ->orderBy('product_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product, 'categories' => Category::orderBy('category_name')->get()]);
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        $product->load('storeProducts.store');
        $mergeCandidates = Product::whereKeyNot($product->id)
            ->where(fn ($q) => $q->where('brand', $product->brand)->orWhere('category_id', $product->category_id))
            ->when($product->size_value, fn ($q) => $q->where('size_value', $product->size_value))
            ->orderBy('product_name')
            ->limit(100)
            ->get();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('category_name')->get(),
            'mergeCandidates' => $mergeCandidates,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request));

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    /**
     * Merge a duplicate into this product: when the automatic matcher did not recognise
     * that two stores sell the same item, the admin can join them here. Future scrapes
     * keep the link because listings are remembered by the store's own product id.
     */
    public function merge(Request $request, Product $product)
    {
        $data = $request->validate(['duplicate_id' => ['required', 'integer', 'exists:products,id', 'different:'.$product->id]]);
        $duplicate = Product::findOrFail($data['duplicate_id']);
        abort_if($duplicate->is($product), 422);

        DB::transaction(function () use ($product, $duplicate) {
            foreach ($duplicate->storeProducts as $listing) {
                $existing = StoreProduct::where('store_id', $listing->store_id)->where('product_id', $product->id)->first();
                if ($existing) {
                    // The store already lists the target: keep the most recently updated price.
                    if ($listing->updated_at > $existing->updated_at) {
                        $existing->update($listing->only(['price', 'availability', 'source', 'source_name', 'source_url', 'external_id']));
                    }
                    $listing->priceReports()->update(['store_product_id' => $existing->id]);
                    $listing->delete();
                } else {
                    $listing->update(['product_id' => $product->id]);
                }
            }
            foreach (ShoppingListItem::where('product_id', $duplicate->id)->get() as $item) {
                $target = ShoppingListItem::where('list_id', $item->list_id)->where('product_id', $product->id)->first();
                if ($target) {
                    $target->increment('quantity', $item->quantity);
                    $item->delete();
                } else {
                    $item->update(['product_id' => $product->id]);
                }
            }
            $product->image_url ??= $duplicate->image_url;
            $product->save();
            $duplicate->delete();
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Products merged.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit' => ['nullable', 'string', 'max:50'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);
    }
}
