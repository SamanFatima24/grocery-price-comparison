<?php

namespace App\Scrapers;

/** One product as it was found on a store's website. */
final class ScrapedItem
{
    public function __construct(
        public readonly string $name,
        public readonly float $price,
        public readonly bool $available,
        public readonly string $categoryName,
        public readonly ?string $url = null,
        public readonly ?string $imageUrl = null,
        public readonly ?string $externalId = null,
    ) {}
}
