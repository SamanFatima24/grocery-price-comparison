<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Services\ScrapeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScrapeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scraper.delay_ms' => 0]);
    }

    private function shopifyStore(string $name, string $host): Store
    {
        return $this->makeStore($name, ['scraper' => 'shopify', 'scraper_config' => [
            'base_url' => "https://{$host}", 'collections' => ['Rice' => ['rice']],
        ]]);
    }

    private function feed(array $products): array
    {
        return ['products' => array_map(fn ($p, $i) => [
            'id' => $i + 1, 'title' => $p[0], 'handle' => 'p'.$i, 'tags' => [], 'product_type' => '', 'images' => [],
            'variants' => [['id' => 100 + $i, 'title' => 'Default Title', 'price' => (string) $p[1], 'available' => $p[2] ?? true]],
        ], $products, array_keys($products))];
    }

    public function test_the_same_product_from_two_stores_is_matched_into_one_comparison(): void
    {
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/collections/*' => Http::sequence()->push($this->feed([['GUARD SUPREME BASMATI RICE 5KG', 2595], ['Falak Extreme Basmati Rice 1 Kg', 575]])),
            'store-b.test/collections/*' => Http::sequence()->push($this->feed([['Guard Supreme Basmati Rice, Extra Long Grain, 5 KG', 2845], ['Guard Ultimate Basmati Rice 5 KG', 2845]])),
        ]);
        $a = $this->shopifyStore('Store A', 'store-a.test');
        $b = $this->shopifyStore('Store B', 'store-b.test');
        $service = app(ScrapeService::class);

        $runA = $service->run($a);
        $runB = $service->run($b);

        $this->assertSame('success', $runA->status, (string) $runA->log);
        $this->assertSame(2, $runA->items_found);
        $this->assertSame(1, $runB->products_created, 'Supreme 5kg matched; Ultimate 5kg is a different product');

        $supreme = Product::where('product_name', 'Guard Supreme Basmati Rice 5kg')->firstOrFail();
        $this->assertSame(2, $supreme->storeProducts()->count());
        $this->assertEquals([2595, 2845], $supreme->storeProducts()->orderBy('price')->pluck('price')->map(fn ($p) => (float) $p)->all());
        $this->assertSame('Rice', $supreme->category->category_name);
        $this->assertNotNull($a->fresh()->last_scraped_at);
    }

    public function test_a_second_run_updates_prices_and_marks_missing_items_unavailable(): void
    {
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/collections/*' => Http::sequence()
                ->push($this->feed([['Sugar 1 Kg', 150], ['Salt 800g', 60]]))
                ->push($this->feed([['Sugar 1 Kg', 165]])),
        ]);
        $store = $this->shopifyStore('Store A', 'store-a.test');
        $service = app(ScrapeService::class);

        $service->run($store);
        $second = $service->run($store);

        $this->assertSame(1, $second->prices_changed);
        $this->assertSame(1, $second->marked_unavailable);
        $this->assertEquals(165, StoreProduct::where('source_name', 'Sugar 1 Kg')->value('price'));
        $this->assertFalse((bool) StoreProduct::where('source_name', 'Salt 800g')->value('availability'));
    }

    public function test_a_store_listing_the_same_product_twice_keeps_the_lowest_price(): void
    {
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/collections/*' => Http::sequence()->push($this->feed([['Sugar 1 Kg', 170], ['SUGAR 1KG', 150], ['Sugar 1kg', 160]])),
        ]);
        app(ScrapeService::class)->run($this->shopifyStore('Store A', 'store-a.test'));

        $this->assertSame(1, StoreProduct::count());
        $this->assertEquals(150, StoreProduct::first()->price);
    }

    public function test_an_admin_merge_is_remembered_on_the_next_scrape(): void
    {
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/collections/*' => Http::sequence()
                ->push($this->feed([['Olpers Milk 1 Ltr', 330]]))
                ->push($this->feed([['Olpers Milk 1 Ltr', 340]])),
        ]);
        $store = $this->shopifyStore('Store A', 'store-a.test');
        app(ScrapeService::class)->run($store);

        // Admin moves the listing to a hand-made product with a different name.
        $target = $this->makeProduct('Olper\'s Full Cream Milk (1 Litre Tetra)');
        StoreProduct::first()->update(['product_id' => $target->id]);

        app(ScrapeService::class)->run($store);

        $this->assertSame($target->id, StoreProduct::first()->product_id);
        $this->assertEquals(340, StoreProduct::first()->price);
    }

    public function test_robots_txt_is_respected(): void
    {
        Http::fake([
            'store-a.test/robots.txt' => Http::response("User-agent: *\nDisallow: /collections/\n"),
            'store-a.test/*' => Http::response($this->feed([['Sugar 1 Kg', 150]])),
        ]);
        $run = app(ScrapeService::class)->run($this->shopifyStore('Store A', 'store-a.test'));

        $this->assertSame('failed', $run->status);
        $this->assertStringContainsString('robots.txt does not allow', $run->log);
        $this->assertSame(0, StoreProduct::count());
    }

    public function test_a_blocked_site_fails_the_run_without_deleting_existing_prices(): void
    {
        $store = $this->shopifyStore('Store A', 'store-a.test');
        $this->listPrice($store, $this->makeProduct('Sugar 1 Kg'), 150)->update(['source' => 'scraper']);
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/*' => Http::response('Forbidden', 403),
        ]);

        $run = app(ScrapeService::class)->run($store);

        $this->assertSame('failed', $run->status);
        $this->assertStringContainsString('refused access (HTTP 403)', $run->log);
        $this->assertTrue((bool) StoreProduct::first()->availability);
    }

    public function test_artisan_command_scrapes_a_store(): void
    {
        Http::fake([
            '*/robots.txt' => Http::response(''),
            'store-a.test/collections/*' => Http::sequence()->push($this->feed([['Sugar 1 Kg', 150]])),
        ]);
        $this->shopifyStore('Store A', 'store-a.test');

        $this->artisan('prices:scrape', ['store' => 'store-a'])->assertSuccessful();
        $this->assertSame(1, StoreProduct::count());
    }
}
