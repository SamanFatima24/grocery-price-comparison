<?php

namespace App\Http\Controllers;

use App\Models\ShoppingList;
use App\Services\ShoppingListCalculator;
use Illuminate\Http\Request;

class ShoppingListController extends Controller
{
    public function index(Request $request)
    {
        $lists = $request->user()->shoppingLists()->withCount('items')->latest()->get();

        return view('lists.index', compact('lists'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'list_name' => ['required', 'string', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);
        $list = $request->user()->shoppingLists()->create($data);

        return redirect()->route('lists.show', $list)->with('success', 'Shopping list created.');
    }

    public function show(Request $request, ShoppingList $list, ShoppingListCalculator $calculator)
    {
        $this->authorizeList($request, $list);
        $summary = $calculator->calculate($list);

        return view('lists.show', compact('list', 'summary'));
    }

    public function update(Request $request, ShoppingList $list)
    {
        $this->authorizeList($request, $list);
        $data = $request->validate([
            'list_name' => ['required', 'string', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);
        $list->update($data);

        return back()->with('success', 'List updated.');
    }

    public function destroy(Request $request, ShoppingList $list)
    {
        $this->authorizeList($request, $list);
        $list->delete();

        return redirect()->route('lists.index')->with('success', 'List deleted.');
    }

    private function authorizeList(Request $request, ShoppingList $list): void
    {
        abort_unless($list->user_id === $request->user()->id, 403);
    }
}
