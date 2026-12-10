<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admins_can_open_admin_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->storeOwner()->create())->get('/admin/users')->assertForbidden();

        foreach (['/admin', '/admin/users', '/admin/stores', '/admin/categories', '/admin/products', '/admin/reports', '/admin/scrape-runs', '/admin/users/create', '/admin/stores/create'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_admin_manages_users_but_cannot_lock_themselves_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'role' => 'store_owner', 'is_active' => 0,
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame('store_owner', $user->fresh()->role);
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'Me', 'email' => $this->admin->email, 'role' => 'customer', 'is_active' => 1,
        ])->assertSessionHasErrors('role');
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('user');
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_admin_manages_categories(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['category_name' => 'Frozen Food', 'icon' => 'bi-snow'])->assertRedirect();
        $category = Category::where('category_name', 'Frozen Food')->firstOrFail();
        $this->assertSame('frozen-food', $category->slug);

        $product = $this->makeProduct('Frozen Peas 500g', $category);
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $this->assertNull($product->fresh()->category_id, 'products survive with no category');
    }

    public function test_admin_creates_a_scraped_store_with_json_config(): void
    {
        $this->actingAs($this->admin)->post(route('admin.stores.store'), [
            'store_name' => 'New Shop', 'is_active' => 1, 'scraper' => 'shopify',
            'scraper_config' => '{"base_url": "https://newshop.test", "collections": {"Rice": ["rice"]}}',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.stores.store'), [
            'store_name' => 'Broken', 'scraper' => 'shopify', 'scraper_config' => '{not json',
        ])->assertSessionHasErrors('scraper_config');
    }

    public function test_admin_merges_duplicate_products(): void
    {
        $a = $this->makeStore('Store A');
        $b = $this->makeStore('Store B');
        $keep = $this->makeProduct('Olpers Milk 1L');
        $dupe = $this->makeProduct('Olper\'s Full Cream Milk 1 Litre');
        $this->listPrice($a, $keep, 330);
        $this->listPrice($b, $dupe, 320);
        $customer = User::factory()->create();
        $customer->shoppingLists()->create(['list_name' => 'L'])->items()->create(['product_id' => $dupe->id, 'quantity' => 2]);

        $this->actingAs($this->admin)->post(route('admin.products.merge', $keep), ['duplicate_id' => $dupe->id])->assertRedirect();

        $this->assertNull(Product::find($dupe->id));
        $this->assertSame(2, $keep->storeProducts()->count());
        $this->assertSame($keep->id, $customer->shoppingLists()->first()->items()->first()->product_id);
    }

    public function test_price_reports_flow_from_customer_to_admin(): void
    {
        $customer = User::factory()->create();
        $listing = $this->listPrice($this->makeStore('Store A'), $this->makeProduct('Sugar 1kg'), 160);

        $this->actingAs($customer)->post(route('reports.store', $listing), [
            'description' => 'Shelf price is 150 now', 'reported_price' => 150,
        ])->assertSessionHasNoErrors();
        $report = PriceReport::firstOrFail();
        $this->assertSame('pending', $report->status);

        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), [
            'status' => 'resolved', 'corrected_price' => 150, 'admin_note' => 'Fixed, thanks!',
        ]);

        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertEquals(150, StoreProduct::first()->price);
        $this->actingAs($customer)->get('/reports')->assertSee('Fixed, thanks!');
    }

    public function test_scrape_button_runs_the_job(): void
    {
        config(['scraper.delay_ms' => 0]);
        Http::fake([
            '*/robots.txt' => Http::response(''),
            '*' => Http::response(['products' => [[
                'id' => 1, 'title' => 'Sugar 1 Kg', 'handle' => 'sugar', 'tags' => [], 'images' => [],
                'variants' => [['id' => 9, 'title' => 'Default Title', 'price' => '150', 'available' => true]],
            ]]]),
        ]);
        $store = $this->makeStore('Shop', ['scraper' => 'shopify', 'scraper_config' => ['base_url' => 'https://shop.test', 'collections' => ['Sugar & Salt' => ['sugar']]]]);

        $this->actingAs($this->admin)->post(route('admin.stores.scrape', $store))->assertRedirect(route('admin.scrape-runs.index'));

        $this->assertSame(1, $store->scrapeRuns()->count());
        $this->assertSame(1, $store->storeProducts()->count());
    }
}
