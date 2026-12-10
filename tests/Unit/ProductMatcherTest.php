<?php

namespace Tests\Unit;

use App\Services\ProductMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMatcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_matches_products_with_similar_names_and_same_pack_size(): void
    {
        $product = $this->makeProduct('Guard Supreme Basmati Rice 5 KG');

        $matcher = app(ProductMatcher::class);

        $match = $matcher->findMatch('Guard Supreme Basmati Rice Extra Long Grain 5 KG');

        $this->assertNotNull($match);
        $this->assertSame($product->id, $match->id);
    }

    public function test_it_does_not_match_products_with_different_pack_sizes(): void
    {
        $this->makeProduct('Guard Supreme Basmati Rice 5 KG');

        $matcher = app(ProductMatcher::class);

        $match = $matcher->findMatch('Guard Supreme Basmati Rice 1 KG');

        $this->assertNull($match);
    }

    public function test_it_does_not_match_products_with_different_brands(): void
    {
        $this->makeProduct('Guard Supreme Basmati Rice 5 KG');

        $matcher = app(ProductMatcher::class);

        $match = $matcher->findMatch('Falak Supreme Basmati Rice 5 KG');

        $this->assertNull($match);
    }

    public function test_it_does_not_match_unrelated_products_from_same_brand(): void
    {
        $this->makeProduct('Guard Supreme Basmati Rice 5 KG');

        $matcher = app(ProductMatcher::class);

        $match = $matcher->findMatch('Guard Cooking Oil 5 KG');

        $this->assertNull($match);
    }
}
