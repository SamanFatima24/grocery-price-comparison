<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_a_store_and_lists_products(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $category = $this->makeCategory();
        $existing = $this->makeProduct('Sugar 1kg', $category);

        $this->actingAs($owner)->post(route('owner.store.store'), ['store_name' => 'Karachi Mart', 'address' => 'Saddar'])->assertRedirect();
        $store = $owner->stores()->firstOrFail();
        $this->assertSame('karachi-mart', $store->slug);

        $this->actingAs($owner)->post(route('owner.products.store', $store), [
            'mode' => 'existing', 'product_id' => $existing->id, 'price' => 152, 'availability' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('owner.products.store', $store), [
            'mode' => 'new', 'product_name' => 'Karachi Mart Salt 800g', 'category_id' => $category->id, 'price' => 55,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $store->storeProducts()->count());
        $new = Product::where('product_name', 'Karachi Mart Salt 800g')->first();
        $this->assertSame('800 g', $new->unit, 'unit detected from the name');
    }

    public function test_owner_cannot_list_the_same_product_twice(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->makeStore('Mine', ['owner_id' => $owner->id]);
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->listPrice($store, $sugar, 150);

        $this->actingAs($owner)->post(route('owner.products.store', $store), [
            'mode' => 'existing', 'product_id' => $sugar->id, 'price' => 140,
        ])->assertSessionHasErrors('product_id');
    }

    public function test_owner_updates_price_and_availability_which_refreshes_the_update_date(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->makeStore('Mine', ['owner_id' => $owner->id]);
        $listing = $this->listPrice($store, $this->makeProduct('Sugar 1kg'), 150);
        $listing->timestamps = false;
        $listing->forceFill(['updated_at' => now()->subWeek()])->save();

        $this->actingAs($owner)->put(route('owner.products.update', $listing), ['price' => 145])->assertRedirect();

        $listing = $listing->fresh();
        $this->assertEquals(145, $listing->price);
        $this->assertFalse($listing->availability, 'unchecked box = not available');
        $this->assertTrue($listing->updated_at->isToday());
    }

    public function test_owner_cannot_touch_another_owners_store(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $intruder = User::factory()->storeOwner()->create();
        $store = $this->makeStore('Mine', ['owner_id' => $owner->id]);
        $listing = $this->listPrice($store, $this->makeProduct('Sugar 1kg'), 150);

        $this->actingAs($intruder)->get(route('owner.products.index', $store))->assertForbidden();
        $this->actingAs($intruder)->put(route('owner.products.update', $listing), ['price' => 1])->assertForbidden();
        $this->actingAs($intruder)->delete(route('owner.products.destroy', $listing))->assertForbidden();
        $this->assertEquals(150, StoreProduct::first()->price);
    }

    public function test_customers_cannot_open_the_owner_module(): void
    {
        $this->actingAs(User::factory()->create())->get('/owner')->assertForbidden();
    }

    public function test_owner_without_a_store_is_asked_to_create_one(): void
    {
        $this->actingAs(User::factory()->storeOwner()->create())->get('/owner')->assertRedirect(route('owner.store.create'));
    }
}
