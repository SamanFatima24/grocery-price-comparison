<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ScrapeStoreJob;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function index()
    {
        $stores = Store::with('owner')
            ->withCount('storeProducts')
            ->with(['scrapeRuns' => fn ($q) => $q->latest()->limit(1)])
            ->orderBy('store_name')
            ->get();

        return view('admin.stores.index', compact('stores'));
    }

    public function create()
    {
        return view('admin.stores.form', $this->formData(new Store(['is_active' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['store_name']);
        Store::create($data);

        return redirect()->route('admin.stores.index')->with('success', 'Store created.');
    }

    public function edit(Store $store)
    {
        return view('admin.stores.form', $this->formData($store));
    }

    public function update(Request $request, Store $store)
    {
        $store->update($this->validated($request));

        return redirect()->route('admin.stores.index')->with('success', 'Store updated.');
    }

    public function destroy(Store $store)
    {
        $store->delete();

        return redirect()->route('admin.stores.index')->with('success', 'Store deleted.');
    }

    /** Start a scrape in the background (needs `php artisan queue:work` running). */
    public function scrape(Store $store)
    {
        abort_unless($store->isScraped(), 422, 'This store has no scraper configured.');
        ScrapeStoreJob::dispatch($store);

        $message = config('queue.default') === 'sync'
            ? 'Scrape finished — see the latest run below.'
            : 'Scrape queued. Make sure a queue worker is running (php artisan queue:work); results appear under "Scrape runs".';

        return redirect()->route('admin.scrape-runs.index')->with('success', $message);
    }

    private function formData(Store $store): array
    {
        return [
            'store' => $store,
            'owners' => User::where('role', User::ROLE_STORE_OWNER)->orderBy('name')->get(),
            'drivers' => array_keys(config('scraper.drivers')),
            'configJson' => $store->scraper_config ? json_encode($store->scraper_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '',
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_STORE_OWNER)],
            'address' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'scraper' => ['nullable', Rule::in(array_keys(config('scraper.drivers')))],
            'scraper_config' => ['nullable', 'json', 'required_with:scraper'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['scraper_config'] = filled($data['scraper_config'] ?? null) ? json_decode($data['scraper_config'], true) : null;

        return $data;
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
