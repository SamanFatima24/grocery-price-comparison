<?php

namespace App\Services;

use App\Models\ShoppingList;
use Illuminate\Support\Collection;

/**
 * Budget calculator for a shopping list.
 *
 *  - "Best mix": every item bought at whichever store is cheapest for it.
 *  - "Single store": the total if everything is bought at one store
 *    (stores missing an item are flagged, so they are not unfairly "cheaper").
 */
class ShoppingListCalculator
{
    public function calculate(ShoppingList $list): array
    {
        $list->loadMissing(['items.product.offers.store']);

        $lines = [];
        $bestTotal = 0.0;
        $unpricedItems = 0;
        $storeTotals = [];   // store_id => ['store' => Store, 'total' => float, 'items' => int]

        foreach ($list->items as $item) {
            $offers = $item->product->offers->sortBy('price')->values(); // available offers, cheapest first
            $cheapest = $offers->first();
            $lineTotal = $cheapest ? round((float) $cheapest->price * $item->quantity, 2) : null;

            if ($cheapest) {
                $bestTotal += $lineTotal;
            } else {
                $unpricedItems++;
            }

            foreach ($offers->unique('store_id') as $offer) {
                $storeTotals[$offer->store_id] ??= ['store' => $offer->store, 'total' => 0.0, 'items' => 0];
                $storeTotals[$offer->store_id]['total'] += (float) $offer->price * $item->quantity;
                $storeTotals[$offer->store_id]['items']++;
            }

            $lines[] = [
                'item' => $item,
                'cheapest' => $cheapest,
                'unit_price' => $cheapest ? (float) $cheapest->price : null,
                'line_total' => $lineTotal,
            ];
        }

        $itemCount = $list->items->count();
        $stores = collect($storeTotals)
            ->map(fn ($s) => $s + [
                'total' => round($s['total'], 2),
                'missing' => $itemCount - $s['items'],
                'complete' => $s['items'] === $itemCount,
            ])
            ->sortBy([['complete', 'desc'], ['total', 'asc']])
            ->values();

        $bestTotal = round($bestTotal, 2);
        $budget = $list->budget !== null ? (float) $list->budget : null;

        return [
            'lines' => $lines,
            'best_total' => $bestTotal,
            'unpriced_items' => $unpricedItems,
            'stores' => $stores,
            'cheapest_single_store' => $stores->firstWhere('complete', true),
            'budget' => $budget,
            'remaining' => $budget !== null ? round($budget - $bestTotal, 2) : null,
            'over_budget' => $budget !== null && $bestTotal > $budget,
        ];
    }

    /** Simple helper used by unit tests and the quick budget calculator. */
    public static function remainingBudget(float $budget, Collection|array $lineTotals): float
    {
        return round($budget - collect($lineTotals)->sum(), 2);
    }
}
