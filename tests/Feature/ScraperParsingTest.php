<?php

namespace Tests\Feature;

use App\Scrapers\MagentoCategoryScraper;
use App\Scrapers\ShopifyScraper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Parsers are tested against real pages saved from the stores' websites (tests/Fixtures). */
class ScraperParsingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scraper.delay_ms' => 0]);
    }

    public function test_magento_listing_page_is_parsed(): void
    {
        $html = file_get_contents(base_path('tests/Fixtures/naheed_category.html'));
        $items = app(MagentoCategoryScraper::class)->parseListing($html, 'Rice');

        $this->assertCount(6, $items);
        $this->assertSame('Naheed Dhamaka Super Basmati Rice, 5KG', $items[2]->name);
        $this->assertSame(2450.0, $items[2]->price);
        $this->assertSame('Rice', $items[2]->categoryName);
        $this->assertSame('https://www.naheed.pk/naheed-dhamaka-super-basmati-rice-5kg', $items[2]->url);
        $this->assertSame('IC-1055260', $items[2]->externalId);
        $this->assertStringStartsWith('https://media.naheed.pk/', $items[2]->imageUrl);
        $this->assertTrue($items[2]->available);
        $this->assertSame("Guard Ultimate Basmati Rice, Nature's Longest, 1 KG", $items[5]->name);
    }

    public function test_magento_scraper_follows_configured_categories(): void
    {
        Http::fake([
            'www.naheed.pk/robots.txt' => Http::response("User-agent: *\nDisallow: /catalogsearch/\n"),
            'www.naheed.pk/groceries/rice*' => Http::response(file_get_contents(base_path('tests/Fixtures/naheed_category.html'))),
        ]);
        $store = $this->makeStore('Naheed', ['scraper' => 'magento', 'scraper_config' => [
            'base_url' => 'https://www.naheed.pk', 'categories' => ['Rice' => ['groceries/rice']],
        ]]);

        $items = iterator_to_array(app(MagentoCategoryScraper::class)->scrape($store, fn () => null), false);

        $this->assertCount(6, $items);
        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent', config('scraper.user_agent')));
    }

    public function test_shopify_products_json_is_parsed(): void
    {
        Http::fake([
            'alfatah.pk/robots.txt' => Http::response("User-agent: *\nDisallow: /cart\n"),
            'alfatah.pk/collections/cleaning/products.json*' => Http::response(file_get_contents(base_path('tests/Fixtures/shopify_products.json'))),
        ]);
        $store = $this->makeStore('Al-Fatah', ['scraper' => 'shopify', 'scraper_config' => [
            'base_url' => 'https://alfatah.pk', 'collections' => ['Household & Laundry' => ['cleaning']],
        ]]);

        $items = iterator_to_array(app(ShopifyScraper::class)->scrape($store, fn () => null), false);

        $this->assertCount(3, $items);
        $this->assertSame('HARPIC TOILET CLEANER POWER PLUS ORIGINAL 750 ML', $items[0]->name);
        $this->assertSame(695.0, $items[0]->price);
        $this->assertFalse($items[0]->available);
        $this->assertSame('68849188569376', $items[0]->externalId);
        $this->assertSame('https://alfatah.pk/products/harpic-toilet-cleaner-power-plus-original-750-ml-1', $items[0]->url);
    }

    public function test_shopify_tag_map_mode_keeps_only_mapped_products(): void
    {
        Http::fake([
            'shop.test/robots.txt' => Http::response('', 404),
            'shop.test/products.json*' => Http::response(file_get_contents(base_path('tests/Fixtures/shopify_products.json'))),
        ]);
        $store = $this->makeStore('Shop', ['scraper' => 'shopify', 'scraper_config' => [
            'base_url' => 'https://shop.test', 'tag_map' => ['Household & Laundry' => ['Multi Purpose Cleaners']],
        ]]);

        $items = iterator_to_array(app(ShopifyScraper::class)->scrape($store, fn () => null), false);

        $this->assertCount(1, $items);
        $this->assertStringContainsString('HARPIC', $items[0]->name);
    }
}
