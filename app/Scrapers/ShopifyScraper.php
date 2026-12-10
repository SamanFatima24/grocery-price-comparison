<?php

namespace App\Scrapers;

use App\Models\Store;
use App\Scrapers\Contracts\Scraper;

/**
 * Scrapes stores built on Shopify (e.g. Al-Fatah) through the public
 * /products.json feed every Shopify shop exposes.
 *
 * scraper_config:
 * {
 *   "base_url": "https://alfatah.pk",
 *   "max_pages": 60,
 *   // EITHER read specific collections ...
 *   "collections": { "Rice": ["rice"], "Cooking Oil & Ghee": ["cooking-oil", "ghee"] },
 *   // ... OR read the whole catalogue and sort products into categories by their tags
 *   "tag_map": { "Rice": ["Rice"], "Cooking Oil & Ghee": ["Cooking Oil", "Banaspati Ghee"] }
 * }
 */
class ShopifyScraper implements Scraper
{
    private const PAGE_SIZE = 250;

    public function __construct(private HttpFetcher $http) {}

    public function scrape(Store $store, callable $log): iterable
    {
        $config = $store->scraper_config ?? [];
        $baseUrl = rtrim($config['base_url'] ?? $store->website ?? '', '/');
        if ($baseUrl === '') {
            throw new ScraperException('scraper_config.base_url is missing');
        }
        $maxPages = (int) ($config['max_pages'] ?? 60);

        if (! empty($config['collections'])) {
            foreach ($config['collections'] as $categoryName => $handles) {
                foreach ((array) $handles as $handle) {
                    $log("Collection '{$handle}' → {$categoryName}");
                    foreach ($this->pages("{$baseUrl}/collections/{$handle}/products.json", $maxPages) as $product) {
                        yield from $this->itemsFor($product, $categoryName, $baseUrl);
                    }
                }
            }

            return;
        }

        $tagMap = $this->normaliseTagMap($config['tag_map'] ?? []);
        if (! $tagMap) {
            throw new ScraperException('Set either scraper_config.collections or scraper_config.tag_map');
        }
        $log('Reading the full catalogue and keeping products whose tags match tag_map');
        foreach ($this->pages("{$baseUrl}/products.json", $maxPages) as $product) {
            if ($categoryName = $this->categoryFromTags($product, $tagMap)) {
                yield from $this->itemsFor($product, $categoryName, $baseUrl);
            }
        }
    }

    /** Walk ?page=1,2,3… until a page comes back empty. */
    private function pages(string $url, int $maxPages): \Generator
    {
        for ($page = 1; $page <= $maxPages; $page++) {
            $products = $this->http->get($url, ['limit' => self::PAGE_SIZE, 'page' => $page])->json('products') ?? [];
            if (! $products) {
                return;
            }
            yield from $products;
            if (count($products) < self::PAGE_SIZE) {
                return;
            }
        }
    }

    private function itemsFor(array $product, string $categoryName, string $baseUrl): \Generator
    {
        $variants = $product['variants'] ?? [];
        $multiple = count($variants) > 1;
        $defaultImage = $product['images'][0]['src'] ?? null;

        foreach ($variants as $variant) {
            $price = (float) ($variant['price'] ?? 0);
            if ($price <= 0) {
                continue;
            }
            $name = trim($product['title'] ?? '');
            $variantTitle = trim($variant['title'] ?? '');
            if ($multiple && $variantTitle !== '' && strcasecmp($variantTitle, 'Default Title') !== 0) {
                $name .= ' '.$variantTitle;
            }

            yield new ScrapedItem(
                name: $name,
                price: $price,
                available: (bool) ($variant['available'] ?? true),
                categoryName: $categoryName,
                url: "{$baseUrl}/products/{$product['handle']}".($multiple ? "?variant={$variant['id']}" : ''),
                imageUrl: $variant['featured_image']['src'] ?? $defaultImage,
                externalId: (string) $variant['id'],
            );
        }
    }

    private function normaliseTagMap(array $tagMap): array
    {
        $result = [];
        foreach ($tagMap as $category => $tags) {
            $result[$category] = array_map(fn ($t) => mb_strtolower(trim($t)), (array) $tags);
        }

        return $result;
    }

    private function categoryFromTags(array $product, array $tagMap): ?string
    {
        $tags = $product['tags'] ?? [];
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }
        $tags = array_map(fn ($t) => mb_strtolower(trim($t)), $tags);
        if (! empty($product['product_type'])) {
            $tags[] = mb_strtolower(trim($product['product_type']));
        }

        foreach ($tagMap as $category => $wanted) {
            if (array_intersect($wanted, $tags)) {
                return $category;
            }
        }

        return null;
    }
}
