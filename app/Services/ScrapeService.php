<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ScrapeRun;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Scrapers\Contracts\Scraper;
use App\Scrapers\ScrapedItem;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs a store's scraper and saves the results:
 *  - finds (or creates) the matching product for every scraped item,
 *  - inserts / updates the store's price for it,
 *  - marks listings that disappeared from the website as unavailable,
 *  - records everything in scrape_runs so the admin can review it.
 */
class ScrapeService
{
    /** @var array<string, int> */
    private array $categoryIds = [];

    /** Listings already updated during the current run (store_product id => true). */
    private array $touchedThisRun = [];

    public function __construct(private ProductMatcher $matcher) {}

    public function scraperFor(Store $store): Scraper
    {
        $class = config("scraper.drivers.{$store->scraper}");
        if (! $class) {
            throw new \InvalidArgumentException("Store '{$store->store_name}' has no valid scraper (got '{$store->scraper}').");
        }

        return app($class);
    }

    /**
     * @param  int|null  $limit  stop after this many items (useful for testing); a limited run never marks items unavailable
     * @param  callable(string):void|null  $output
     */
    public function run(Store $store, ?int $limit = null, ?callable $output = null): ScrapeRun
    {
        $run = ScrapeRun::create(['store_id' => $store->id, 'status' => 'running', 'started_at' => now()]);
        $lines = [];
        $log = function (string $message) use (&$lines, $output) {
            $lines[] = '['.now()->format('H:i:s').'] '.$message;
            if ($output) {
                $output($message);
            }
        };

        $this->touchedThisRun = [];
        $seenIds = [];
        $stats = ['items_found' => 0, 'products_created' => 0, 'prices_updated' => 0, 'prices_changed' => 0, 'marked_unavailable' => 0];
        $status = 'success';

        try {
            foreach ($this->scraperFor($store)->scrape($store, $log) as $item) {
                $stats['items_found']++;
                [$storeProduct, $created, $changed] = $this->import($store, $item);
                $seenIds[$storeProduct->id] = true;
                $stats['products_created'] += $created ? 1 : 0;
                $stats['prices_updated']++;
                $stats['prices_changed'] += $changed ? 1 : 0;

                if ($limit && $stats['items_found'] >= $limit) {
                    $log("Stopped after {$limit} items (--limit).");
                    $status = 'partial';
                    break;
                }
            }
        } catch (Throwable $e) {
            $log('ERROR: '.$e->getMessage());
            $status = $stats['items_found'] > 0 ? 'partial' : 'failed';
        }

        if ($status === 'success' && $stats['items_found'] > 0 && config('scraper.mark_missing_unavailable')) {
            $stats['marked_unavailable'] = StoreProduct::where('store_id', $store->id)
                ->where('source', 'scraper')
                ->where('availability', true)
                ->whereNotIn('id', array_keys($seenIds))
                ->update(['availability' => false, 'updated_at' => now()]);
        }

        if ($stats['items_found'] > 0) {
            $store->forceFill(['last_scraped_at' => now()])->save();
        }

        $log(sprintf('Finished: %d items, %d new products, %d price changes, %d marked unavailable.',
            $stats['items_found'], $stats['products_created'], $stats['prices_changed'], $stats['marked_unavailable']));

        $run->update($stats + ['status' => $status, 'log' => implode("\n", $lines), 'finished_at' => now()]);

        return $run;
    }

    /** @return array{0: StoreProduct, 1: bool, 2: bool} [listing, product was created, price changed] */
    public function import(Store $store, ScrapedItem $item): array
    {
        // 1. Already linked on a previous run? Keep that link (it may have been fixed by an admin).
        $listing = null;
        if ($item->externalId) {
            $listing = StoreProduct::where('store_id', $store->id)->where('external_id', $item->externalId)->first();
        }
        if (! $listing && $item->url) {
            $listing = StoreProduct::where('store_id', $store->id)->where('source_url', $item->url)->first();
        }

        $createdProduct = false;
        if (! $listing) {
            [$product, $createdProduct] = $this->matcher->findOrCreate(
                $item->name, $this->categoryId($item->categoryName), $item->imageUrl
            );
            // This store may already list the matched product under another id: update that row.
            $listing = StoreProduct::firstOrNew(['store_id' => $store->id, 'product_id' => $product->id]);
        }

        // Some stores list one product several times (e.g. per city branch).
        // Within one run keep the lowest available price instead of whichever came last.
        if ($listing->exists && isset($this->touchedThisRun[$listing->id])) {
            $keepCurrent = ($listing->availability && ! $item->available)
                || ($listing->availability === $item->available && (float) $listing->price <= $item->price);
            if ($keepCurrent) {
                return [$listing, $createdProduct, false];
            }
        }

        $changed = $listing->exists && ! isset($this->touchedThisRun[$listing->id])
            && (float) $listing->price !== round($item->price, 2);
        $listing->fill([
            'price' => $item->price,
            'availability' => $item->available,
            'source' => 'scraper',
            'source_name' => Str::limit($item->name, 250, ''),
            'source_url' => $item->url ? Str::limit($item->url, 500, '') : null,
            'external_id' => $item->externalId,
        ]);
        $listing->updated_at = now(); // "price checked" date, even when the price did not change
        $listing->save();
        $this->touchedThisRun[$listing->id] = true;

        return [$listing, $createdProduct, $changed];
    }

    private function categoryId(string $name): int
    {
        return $this->categoryIds[$name] ??= Category::firstOrCreate(
            ['category_name' => $name],
            ['slug' => Str::slug($name)]
        )->id;
    }
}
