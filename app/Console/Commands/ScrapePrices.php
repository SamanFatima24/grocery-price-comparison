<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Services\ScrapeService;
use Illuminate\Console\Command;

class ScrapePrices extends Command
{
    protected $signature = 'prices:scrape
                            {store? : Store id or slug (default: every active store that has a scraper)}
                            {--limit= : Stop after this many products per store (for testing)}';

    protected $description = 'Scrape current grocery prices from the stores\' websites';

    public function handle(ScrapeService $service): int
    {
        $query = Store::active()->whereNotNull('scraper');
        if ($key = $this->argument('store')) {
            $query->where(fn ($q) => $q->where('id', $key)->orWhere('slug', $key));
        }
        $stores = $query->get();

        if ($stores->isEmpty()) {
            $this->error('No matching store with a scraper was found.');

            return self::FAILURE;
        }

        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $failed = false;
        foreach ($stores as $store) {
            $this->info("Scraping {$store->store_name} ({$store->scraper})…");
            $run = $service->run($store, $limit, fn ($line) => $this->line('  '.$line));
            $this->line("  → status: <comment>{$run->status}</comment>");
            $failed = $failed || $run->status === 'failed';
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
