<?php

namespace App\Scrapers\Contracts;

use App\Models\Store;
use App\Scrapers\ScrapedItem;

interface Scraper
{
    /**
     * Yield every product found on the store's website.
     *
     * @param  callable(string):void  $log  receives progress messages
     * @return iterable<ScrapedItem>
     */
    public function scrape(Store $store, callable $log): iterable;
}
