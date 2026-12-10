<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_proposal_example_highlights_store_b_as_cheapest(): void
    {
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->listPrice($this->makeStore('Store A'), $sugar, 160);
        $this->listPrice($this->makeStore('Store B'), $sugar, 150);
        $this->listPrice($this->makeStore('Store C'), $sugar, 170);

        $response = $this->get(route('products.show', $sugar))->assertOk();

        $response->assertSeeInOrder(['Store B', 'Rs. 150', 'Store A', 'Rs. 160', 'Store C', 'Rs. 170']);
        $response->assertSee('Lowest price');
        $response->assertSee('You save up to');
        $this->assertSame(150.0, (float) $response->viewData('lowest'));
    }

    public function test_unavailable_and_inactive_stores_are_not_the_lowest(): void
    {
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->listPrice($this->makeStore('Out Of Stock Mart'), $sugar, 100, available: false);
        $this->listPrice($this->makeStore('Closed Mart', ['is_active' => false]), $sugar, 90);
        $this->listPrice($this->makeStore('Open Mart'), $sugar, 155);

        $response = $this->get(route('products.show', $sugar));

        $this->assertSame(155.0, (float) $response->viewData('lowest'));
        $response->assertDontSee('Closed Mart');
        $response->assertSee('Not available');
    }

    public function test_search_by_name_and_category(): void
    {
        $sugar = $this->makeProduct('Sugar 1kg', $this->makeCategory('Sugar & Salt'));
        $rice = $this->makeProduct('Guard Basmati Rice 5kg', $rice_cat = $this->makeCategory('Rice'));
        $store = $this->makeStore('Store A');
        $this->listPrice($store, $sugar, 150);
        $this->listPrice($store, $rice, 2500);

        $this->get('/products?q=sugar')->assertSee('Sugar 1kg')->assertDontSee('Guard Basmati');
        $this->get('/products?q=basmati+5kg')->assertSee('Guard Basmati Rice 5kg');
        $this->get('/products?category='.$rice_cat->id)->assertSee('Guard Basmati')->assertDontSee('Sugar 1kg');
    }

    public function test_search_results_show_lowest_price_and_store_count(): void
    {
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->listPrice($this->makeStore('Store A'), $sugar, 160);
        $this->listPrice($this->makeStore('Store B'), $sugar, 150);

        $this->get('/products?q=sugar&compared=1')
            ->assertSee('Rs. 150')
            ->assertSee('2 stores')
            ->assertSee('save Rs. 10');
    }

    public function test_home_and_store_pages_load(): void
    {
        $store = $this->makeStore('Store A');
        $this->listPrice($store, $this->makeProduct('Sugar 1kg'), 150);

        $this->get('/')->assertOk()->assertSee('Compare grocery prices');
        $this->get('/stores')->assertOk()->assertSee('Store A');
        $this->get(route('stores.show', $store))->assertOk()->assertSee('Sugar 1kg');
    }
}
