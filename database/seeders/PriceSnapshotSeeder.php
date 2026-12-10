<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Scrapers\ScrapedItem;
use App\Services\ScrapeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Loads prices that were scraped earlier (database/data/price_snapshot.json) so the
 * site has real data right after installation. Each price keeps the date it was scraped.
 * Run `php artisan prices:scrape` afterwards to get today's prices.
 */
class PriceSnapshotSeeder extends Seeder
{
    public function run(ScrapeService $service): void
    {
        $path = database_path('data/price_snapshot.json');
        if (! is_file($path)) {
            $this->command?->warn('No price snapshot found; run `php artisan prices:scrape` to collect prices.');

            return;
        }

        $data = json_decode(file_get_contents($path), true);
        $stores = Store::whereNotNull('scraper')->get()->keyBy('slug');
        $count = 0;
        $latest = [];

        foreach ($data['items'] ?? [] as $row) {
            $store = $stores[$row['store']] ?? null;
            if (! $store) {
                continue;
            }
            [$listing] = $service->import($store, new ScrapedItem(
                name: $row['name'],
                price: (float) $row['price'],
                available: (bool) $row['available'],
                categoryName: $row['category'],
                url: $row['url'] ?? null,
                imageUrl: $row['image'] ?? null,
                externalId: $row['external_id'] ?? null,
            ));
            $scrapedAt = Carbon::parse($row['scraped_at']);
            $listing->timestamps = false;
            $listing->forceFill(['updated_at' => $scrapedAt])->save();
            $latest[$store->id] = max($latest[$store->id] ?? $scrapedAt, $scrapedAt);
            $count++;
        }

        foreach ($latest as $storeId => $at) {
            Store::whereKey($storeId)->update(['last_scraped_at' => $at]);
        }

        $this->command?->info("Imported {$count} scraped prices from the snapshot.");
    }
}
