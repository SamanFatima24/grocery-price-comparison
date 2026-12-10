<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreProductController extends Controller
{
    use Concerns;

    public function index(Request $request, Store $store)
    {
        $this->authorizeStore($request, $store);

        $listings = $store->storeProducts()
            ->with('product.category')
            ->join('products', 'products.id', '=', 'store_products.product_id')
            ->when($request->filled('q'), fn ($q) => $q->where('products.product_name', 'like', '%'.$request->q.'%'))
            ->orderBy('products.product_name')
            ->select('store_products.*')
            ->paginate(25)
            ->withQueryString();

        return view('owner.products.index', compact('store', 'listings'));
    }

    public function create(Request $request, Store $store)
    {
        $this->authorizeStore($request, $store);

        $existing = $store->storeProducts()->pluck('product_id');
        $products = Product::whereNotIn('id', $existing)
            ->when($request->filled('q'), fn ($q) => $q->search($request->q))
            ->orderBy('product_name')
            ->limit(50)
            ->get();

        return view('owner.products.create', [
            'store' => $store,
            'products' => $products,
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function store(Request $request, Store $store)
    {
        $this->authorizeStore($request, $store);

        $data = $request->validate([
            'mode' => ['required', 'in:existing,new'],
            'product_id' => ['required_if:mode,existing', 'nullable', 'integer', 'exists:products,id',
                Rule::unique('store_products')->where('store_id', $store->id)],
            'product_name' => ['required_if:mode,new', 'nullable', 'string', 'max:255'],
            'category_id' => ['required_if:mode,new', 'nullable', 'integer', 'exists:categories,id'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'availability' => ['nullable', 'boolean'],
        ], ['product_id.unique' => 'This product is already listed in your store.']);

        if ($data['mode'] === 'new') {
            $product = Product::firstOrCreate(
                ['product_name' => trim($data['product_name'])],
                ['category_id' => $data['category_id'], 'unit' => $data['unit'] ?? null]
            );
            if ($store->storeProducts()->where('product_id', $product->id)->exists()) {
                return back()->withInput()->withErrors(['product_name' => 'This product is already listed in your store.']);
            }
        } else {
            $product = Product::findOrFail($data['product_id']);
        }

        $store->storeProducts()->create([
            'product_id' => $product->id,
            'price' => $data['price'],
            'availability' => $request->boolean('availability', true),
            'source' => 'manual',
        ]);

        return redirect()->route('owner.products.index', $store)->with('success', "\"{$product->product_name}\" added.");
    }

    public function edit(Request $request, StoreProduct $storeProduct)
    {
        $this->authorizeStore($request, $storeProduct->store);

        return view('owner.products.edit', ['listing' => $storeProduct->load('product', 'store')]);
    }

    public function update(Request $request, StoreProduct $storeProduct)
    {
        $this->authorizeStore($request, $storeProduct->store);
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'availability' => ['nullable', 'boolean'],
        ]);
        $storeProduct->update(['price' => $data['price'], 'availability' => $request->boolean('availability'), 'source' => 'manual']);
        $storeProduct->touch();

        return redirect()->route('owner.products.index', $storeProduct->store)->with('success', 'Price updated.');
    }

    public function destroy(Request $request, StoreProduct $storeProduct)
    {
        $this->authorizeStore($request, $storeProduct->store);
        $store = $storeProduct->store;
        $storeProduct->delete();

        return redirect()->route('owner.products.index', $store)->with('success', 'Product removed from your store.');
    }
}
