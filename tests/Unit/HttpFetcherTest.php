<?php

namespace Tests\Unit;

use App\Scrapers\HttpFetcher;
use App\Scrapers\ScraperException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpFetcherTest extends TestCase
{
    public function test_it_returns_successful_response(): void
    {
        config([
            'scraper.respect_robots_txt' => false,
            'scraper.delay_ms' => 0,
            'scraper.retries' => 0,
        ]);

        Http::fake([
            'shop.test/products' => Http::response('Products found', 200),
        ]);

        $response = app(HttpFetcher::class)->get('https://shop.test/products');

        $this->assertSame(200, $response->status());
        $this->assertSame('Products found', $response->body());
    }

    public function test_it_blocks_urls_disallowed_by_robots_txt(): void
    {
        config([
            'scraper.respect_robots_txt' => true,
            'scraper.delay_ms' => 0,
            'scraper.retries' => 0,
        ]);

        Http::fake([
            'shop.test/robots.txt' => Http::response(
                "User-agent: *\nDisallow: /private/\n"
            ),
        ]);

        try {
            app(HttpFetcher::class)->get('https://shop.test/private/products');

            $this->fail('Expected ScraperException was not thrown.');
        } catch (ScraperException $e) {
            $this->assertStringContainsString('robots.txt', $e->getMessage());
        }

        Http::assertSentCount(1);
    }
}
