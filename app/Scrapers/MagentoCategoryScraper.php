<?php

namespace App\Scrapers;

use App\Models\Store;
use App\Scrapers\Contracts\Scraper;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Scrapes Magento 2 stores (e.g. Naheed) by reading their category listing pages
 * and parsing the product cards in the HTML.
 *
 * scraper_config:
 * {
 *   "base_url": "https://www.naheed.pk",
 *   "max_pages": 10,
 *   "categories": { "Rice": ["groceries-pets/baking-cooking/rice"], ... }
 * }
 */
class MagentoCategoryScraper implements Scraper
{
    public function __construct(private HttpFetcher $http) {}

    public function scrape(Store $store, callable $log): iterable
    {
        $config = $store->scraper_config ?? [];
        $baseUrl = rtrim($config['base_url'] ?? $store->website ?? '', '/');
        if ($baseUrl === '' || empty($config['categories'])) {
            throw new ScraperException('scraper_config needs base_url and categories');
        }
        $maxPages = (int) ($config['max_pages'] ?? 10);

        foreach ($config['categories'] as $categoryName => $paths) {
            foreach ((array) $paths as $path) {
                $url = $baseUrl.'/'.ltrim($path, '/');
                $log("Category page {$url} → {$categoryName}");
                $seen = [];
                for ($page = 1; $page <= $maxPages; $page++) {
                    $html = $this->http->get($url, $page > 1 ? ['p' => $page] : [])->body();
                    $newOnPage = 0;
                    foreach ($this->parseListing($html, $categoryName) as $item) {
                        $key = $item->externalId ?? $item->url ?? $item->name;
                        if (isset($seen[$key])) {
                            continue;
                        }
                        $seen[$key] = true;
                        $newOnPage++;
                        yield $item;
                    }
                    // Magento repeats the last page when ?p= goes past the end.
                    if ($newOnPage === 0 || ! $this->hasNextPage($html)) {
                        break;
                    }
                }
            }
        }
    }

    /** @return ScrapedItem[] */
    public function parseListing(string $html, string $categoryName): array
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $items = [];
        foreach ($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " product-item-info ")]') as $card) {
            if ($item = $this->parseCard($xpath, $card, $categoryName)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    private function parseCard(DOMXPath $xpath, DOMElement $card, string $categoryName): ?ScrapedItem
    {
        $link = $this->first($xpath, './/a[contains(@class, "product-item-link")]', $card);
        $name = $link ? trim(preg_replace('/\s+/', ' ', $link->textContent)) : '';
        if ($name === '') {
            $img = $this->first($xpath, './/img[contains(@class, "product-image-photo")]', $card);
            $name = $img ? trim($img->getAttribute('alt')) : '';
        }
        if ($name === '') {
            return null;
        }

        $price = $this->price($xpath, $card);
        if ($price <= 0) {
            return null;
        }

        $url = $link?->getAttribute('href')
            ?: $this->first($xpath, './/a[contains(@class, "product-item-photo")]', $card)?->getAttribute('href');
        $image = $this->first($xpath, './/img[contains(@class, "product-image-photo")]', $card)?->getAttribute('src');
        $form = $this->first($xpath, './/form[@data-role="tocart-form"]', $card);
        $externalId = $form?->getAttribute('data-product-sku')
            ?: ($this->first($xpath, './/input[@name="product"]', $card)?->getAttribute('value') ?: null);

        $outOfStock = $this->first($xpath, './/*[contains(@class, "stock") and contains(@class, "unavailable")]', $card) !== null;

        return new ScrapedItem(
            name: html_entity_decode($name, ENT_QUOTES | ENT_HTML5),
            price: $price,
            available: ! $outOfStock,
            categoryName: $categoryName,
            url: $url ?: null,
            imageUrl: $image ?: null,
            externalId: $externalId ?: null,
        );
    }

    private function price(DOMXPath $xpath, DOMElement $card): float
    {
        // Prefer the final (sale) price, then any price amount, then the hidden form field.
        foreach ([
            './/*[@data-price-type="finalPrice"]/@data-price-amount',
            './/*[@data-price-amount]/@data-price-amount',
            './/input[@name="price"]/@value',
        ] as $query) {
            foreach ($xpath->query($query, $card) as $attr) {
                $value = (float) $attr->nodeValue;
                if ($value > 0) {
                    return $value;
                }
            }
        }

        return 0.0;
    }

    private function hasNextPage(string $html): bool
    {
        return str_contains($html, 'action  next') || str_contains($html, 'action next')
            || (bool) preg_match('/class="[^"]*\bnext\b[^"]*"[^>]*href=/', $html);
    }

    private function first(DOMXPath $xpath, string $query, DOMElement $context): ?DOMElement
    {
        $node = $xpath->query($query, $context)->item(0);

        return $node instanceof DOMElement ? $node : null;
    }
}
