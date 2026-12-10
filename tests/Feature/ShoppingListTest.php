<?php

namespace Tests\Feature;

use App\Models\ShoppingList;
use App\Models\User;
use App\Services\ShoppingListCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_builds_a_list_and_sees_totals_and_remaining_budget(): void
    {
        $user = User::factory()->create();
        $a = $this->makeStore('Store A');
        $b = $this->makeStore('Store B');
        $sugar = $this->makeProduct('Sugar 1kg');
        $oil = $this->makeProduct('Dalda Cooking Oil 1 Ltr');
        $this->listPrice($a, $sugar, 160);
        $this->listPrice($b, $sugar, 150);
        $this->listPrice($a, $oil, 600);
        $this->listPrice($b, $oil, 620);

        $this->actingAs($user)->post('/lists', ['list_name' => 'Monthly', 'budget' => 2000])->assertRedirect();
        $list = ShoppingList::firstOrFail();
        $this->actingAs($user)->post(route('lists.items.store', $list), ['product_id' => $sugar->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('list-items.quick-add'), ['product_id' => $oil->id, 'list_id' => $list->id]);

        $summary = app(ShoppingListCalculator::class)->calculate($list->fresh());

        // Best mix: 2 x 150 (Store B) + 600 (Store A) = 900
        $this->assertSame(900.0, $summary['best_total']);
        $this->assertSame(1100.0, $summary['remaining']);
        $this->assertFalse($summary['over_budget']);
        // One store only: A = 320 + 600 = 920, B = 300 + 620 = 920
        $this->assertSame(920.0, $summary['cheapest_single_store']['total']);

        $this->actingAs($user)->get(route('lists.show', $list))
            ->assertOk()->assertSee('Rs. 900')->assertSee('Remaining budget')->assertSee('Rs. 1,100');
    }

    public function test_quantities_can_be_updated_and_items_removed(): void
    {
        $user = User::factory()->create();
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->listPrice($this->makeStore('Store A'), $sugar, 150);
        $list = $user->shoppingLists()->create(['list_name' => 'L', 'budget' => 400]);
        $item = $list->items()->create(['product_id' => $sugar->id, 'quantity' => 1]);

        $this->actingAs($user)->patch(route('list-items.update', $item), ['quantity' => 3])->assertSessionHasNoErrors();
        $summary = app(ShoppingListCalculator::class)->calculate($list->fresh());
        $this->assertSame(450.0, $summary['best_total']);
        $this->assertTrue($summary['over_budget']);
        $this->assertSame(-50.0, $summary['remaining']);

        $this->actingAs($user)->delete(route('list-items.destroy', $item));
        $this->assertSame(0, $list->items()->count());
    }

    public function test_adding_the_same_product_twice_increases_quantity(): void
    {
        $user = User::factory()->create();
        $sugar = $this->makeProduct('Sugar 1kg');
        $this->actingAs($user)->post(route('list-items.quick-add'), ['product_id' => $sugar->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('list-items.quick-add'), ['product_id' => $sugar->id, 'quantity' => 1]);

        $this->assertSame(1, $user->shoppingLists()->count(), 'a default list is created');
        $this->assertSame(3, $user->shoppingLists()->first()->items()->first()->quantity);
    }

    public function test_items_not_sold_anywhere_are_flagged_and_not_counted(): void
    {
        $user = User::factory()->create();
        $list = $user->shoppingLists()->create(['list_name' => 'L']);
        $list->items()->create(['product_id' => $this->makeProduct('Rare Item')->id, 'quantity' => 1]);

        $summary = app(ShoppingListCalculator::class)->calculate($list);

        $this->assertSame(0.0, $summary['best_total']);
        $this->assertSame(1, $summary['unpriced_items']);
    }

    public function test_users_cannot_see_or_change_other_peoples_lists(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $list = $owner->shoppingLists()->create(['list_name' => 'Private']);
        $item = $list->items()->create(['product_id' => $this->makeProduct('Sugar 1kg')->id, 'quantity' => 1]);

        $this->actingAs($other)->get(route('lists.show', $list))->assertForbidden();
        $this->actingAs($other)->delete(route('lists.destroy', $list))->assertForbidden();
        $this->actingAs($other)->patch(route('list-items.update', $item), ['quantity' => 9])->assertForbidden();
        $this->actingAs($other)->post(route('list-items.quick-add'), ['product_id' => $item->product_id, 'list_id' => $list->id])->assertNotFound();
    }

    public function test_list_names_are_escaped_in_messages(): void
    {
        $user = User::factory()->create();
        $list = $user->shoppingLists()->create(['list_name' => '<script>alert(1)</script>']);

        $this->actingAs($user)->from('/products')->post(route('list-items.quick-add'), [
            'product_id' => $this->makeProduct('Sugar 1kg')->id, 'list_id' => $list->id,
        ]);
        $this->actingAs($user)->get('/products')->assertDontSee('<script>alert(1)</script>', false);
    }
}
