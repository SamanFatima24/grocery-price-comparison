<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StoreController extends Controller
{
    use Concerns;

    public function create()
    {
        return view('owner.store-form', ['store' => new Store]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['store_name']);
        $store = $request->user()->stores()->create($data);

        return redirect()->route('owner.products.index', $store)->with('success', 'Store created. Now add your products and prices.');
    }

    public function edit(Request $request, Store $store)
    {
        $this->authorizeStore($request, $store);

        return view('owner.store-form', compact('store'));
    }

    public function update(Request $request, Store $store)
    {
        $this->authorizeStore($request, $store);
        $store->update($this->validated($request));

        return redirect()->route('owner.dashboard')->with('success', 'Store details saved.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'store';
        $slug = $base;
        for ($i = 2; Store::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
