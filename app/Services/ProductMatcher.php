<?php

namespace App\Services;

use App\Models\Product;

/**
 * Decides whether a product scraped from one store is the same item another store sells,
 * so that their prices can be compared side by side.
 *
 * Rules (chosen to prefer "no match" over a wrong match):
 *   1. Pack size must be identical (e.g. both 1000 g).
 *   2. Brand (first word) must be identical.
 *   3. Every word of the shorter name must appear in the longer name
 *      ("Guard Supreme Basmati Rice" matches "Guard Supreme Basmati Rice Extra Long Grain",
 *       but "Guard Ultimate ..." never matches "Guard Supreme ...").
 *   4. Among the candidates passing 1-3, the one with the highest Dice similarity wins,
 *      provided it is at least MIN_DICE.
 */
class ProductMatcher
{
    public const MIN_DICE = 0.5;

    public function __construct(private ProductNameNormalizer $normalizer) {}

    public function findMatch(string $name): ?Product
    {
        $parsed = $this->normalizer->parse($name);
        if (empty($parsed['tokens'])) {
            return null;
        }

        $query = Product::query();
        if ($parsed['size_value'] === null) {
            $query->whereNull('size_value');
        } else {
            $query->where('size_unit', $parsed['size_unit'])
                ->whereBetween('size_value', [$parsed['size_value'] - 0.001, $parsed['size_value'] + 0.001]);
        }
        if ($parsed['brand']) {
            $query->where('brand', $parsed['brand']);
        }

        $best = null;
        $bestScore = 0.0;
        foreach ($query->limit(500)->get() as $candidate) {
            $score = $this->score($parsed['tokens'], $this->normalizer->parse($candidate->product_name)['tokens']);
            if ($score > $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }
        }

        return $bestScore >= self::MIN_DICE ? $best : null;
    }

    /** Returns the Dice similarity, or 0 when the subset rule fails. */
    public function score(array $a, array $b): float
    {
        if (! $a || ! $b) {
            return 0.0;
        }
        $common = count(array_intersect($a, $b));
        if ($common < min(count($a), count($b))) {
            return 0.0;
        }

        return 2 * $common / (count($a) + count($b));
    }

    public function findOrCreate(string $name, ?int $categoryId, ?string $imageUrl = null): array
    {
        if ($match = $this->findMatch($name)) {
            if (! $match->image_url && $imageUrl) {
                $match->update(['image_url' => $imageUrl]);
            }
            if (! $match->category_id && $categoryId) {
                $match->update(['category_id' => $categoryId]);
            }

            return [$match, false];
        }

        $parsed = $this->normalizer->parse($name);
        $product = Product::create([
            'product_name' => $this->normalizer->displayName($name),
            'category_id' => $categoryId,
            'brand' => $parsed['brand'],
            'unit' => $parsed['unit_label'],
            'size_value' => $parsed['size_value'],
            'size_unit' => $parsed['size_unit'],
            'image_url' => $imageUrl,
        ]);

        return [$product, true];
    }
}
