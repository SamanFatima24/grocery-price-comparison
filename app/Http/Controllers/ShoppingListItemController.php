<?php

namespace App\Http\Controllers;

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use Illuminate\Http\Request;

class ShoppingListItemController extends Controller
{
    /** Add a product to a specific list (from the list page or product page). */
    public function store(Request $request, ShoppingList $list)
    {
        abort_unless($list->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $this->addToList($list, (int) $data['product_id'], (int) ($data['quantity'] ?? 1));

        return back()->with('success', 'Added to "'.e($list->list_name).'".');
    }

    /** "Add to list" without choosing a list: uses (or creates) the user's latest list. */
    public function quickAdd(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'list_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $lists = $request->user()->shoppingLists();
        $list = ! empty($data['list_id'])
            ? $lists->findOrFail($data['list_id'])
            : ($lists->latest()->first() ?? $request->user()->shoppingLists()->create(['list_name' => 'My Shopping List']));

        $this->addToList($list, (int) $data['product_id'], (int) ($data['quantity'] ?? 1));

        // Flash messages are rendered as HTML, so user text is escaped here.
        return back()->with('success', 'Added to "'.e($list->list_name).'". <a href="'.route('lists.show', $list).'" class="alert-link">View list</a>');
    }

    public function update(Request $request, ShoppingListItem $item)
    {
        $this->authorizeItem($request, $item);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']]);
        $item->update($data);

        return back()->with('success', 'Quantity updated.');
    }

    public function destroy(Request $request, ShoppingListItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->delete();

        return back()->with('success', 'Item removed.');
    }

    private function addToList(ShoppingList $list, int $productId, int $quantity): void
    {
        $item = $list->items()->firstOrNew(['product_id' => $productId]);
        $item->quantity = ($item->exists ? $item->quantity : 0) + $quantity;
        $item->save();
    }

    private function authorizeItem(Request $request, ShoppingListItem $item): void
    {
        abort_unless($item->shoppingList->user_id === $request->user()->id, 403);
    }
}
