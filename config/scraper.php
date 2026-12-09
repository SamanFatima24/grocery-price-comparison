<?php

use App\Scrapers\MagentoCategoryScraper;
use App\Scrapers\ShopifyScraper;

return [
    /*
    |--------------------------------------------------------------------------
    | Web scraping settings
    |--------------------------------------------------------------------------
    | The scraper identifies itself honestly, waits between requests and obeys
    | each site's robots.txt. Please keep the delay reasonable: these are real
    | shops' websites.
    */

    'user_agent' => env('SCRAPER_USER_AGENT', 'GroceryPriceComparisonBot/1.0 (university project; price comparison)'),

    // Pause between two requests to the same site, in milliseconds.
    'delay_ms' => (int) env('SCRAPER_DELAY_MS', 2000),

    'timeout' => (int) env('SCRAPER_TIMEOUT', 30),

    // How many times to retry a request that failed with 429 / 5xx / network error.
    'retries' => (int) env('SCRAPER_RETRIES', 2),

    'respect_robots_txt' => (bool) env('SCRAPER_RESPECT_ROBOTS', true),

    // After a complete run, listings the store no longer shows are marked "not available".
    'mark_missing_unavailable' => true,

    /*
    | Scraper drivers. A store's "scraper" column holds one of these keys and
    | its "scraper_config" column holds the driver's settings (see README).
    */
    'drivers' => [
        'shopify' => ShopifyScraper::class,
        'magento' => MagentoCategoryScraper::class,
    ],
];
