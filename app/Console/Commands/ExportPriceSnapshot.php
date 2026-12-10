<?php

namespace App\Console\Commands;

use App\Models\StoreProduct;
use Illuminate\Console\Command;

class ExportPriceSnapshot extends Command
{
    protected $signature = 'prices:snapshot {--path=database/data/price_snapshot.json}';

    protected $description = 'Save all scraped prices to a JSON file so a fresh install can be seeded without internet access';

    public function handle(): int
    {
        $rows = StoreProduct::with(['store', 'product.category'])
            ->where('source', 'scraper')
            ->orderBy('store_id')->orderBy('id')
            ->get()
            ->map(fn (StoreProduct $sp) => [
                'store' => $sp->store->slug,
                'name' => $sp->source_name ?? $sp->product->product_name,
                'price' => (float) $sp->price,
                'available' => $sp->availability,
                'category' => $sp->product->category?->category_name ?? 'Uncategorised',
                'url' => $sp->source_url,
                'image' => $sp->product->image_url,
                'external_id' => $sp->external_id,
                'scraped_at' => $sp->updated_at->toIso8601String(),
            ]);

        $path = base_path($this->option('path'));
        file_put_contents($path, json_encode([
            'generated_at' => now()->toIso8601String(),
            'items' => $rows,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $this->info("Saved {$rows->count()} prices to {$path}");

        return self::SUCCESS;
    }
}
