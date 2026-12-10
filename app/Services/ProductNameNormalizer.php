<?php

namespace App\Services;

/**
 * Turns a raw product title such as "GUARD Supreme Basmati Rice, Extra Long Grain - 5 KG"
 * into data that can be compared across stores:
 *   - size_value / size_unit  (5000 / g)
 *   - tokens                  (["basmati","extra","grain","guard","long","rice","supreme"])
 *   - key                     ("basmati extra grain guard long rice supreme|5000g")
 *   - brand                   ("Guard")
 */
class ProductNameNormalizer
{
    /** unit alias => [base unit, multiplier] */
    private const UNITS = [
        'kg' => ['g', 1000], 'kgs' => ['g', 1000], 'kilo' => ['g', 1000], 'kilogram' => ['g', 1000], 'kilograms' => ['g', 1000],
        'g' => ['g', 1], 'gm' => ['g', 1], 'gms' => ['g', 1], 'gr' => ['g', 1], 'grm' => ['g', 1], 'gram' => ['g', 1], 'grams' => ['g', 1],
        'mg' => ['g', 0.001],
        'l' => ['ml', 1000], 'lt' => ['ml', 1000], 'ltr' => ['ml', 1000], 'ltrs' => ['ml', 1000], 'litre' => ['ml', 1000],
        'litres' => ['ml', 1000], 'liter' => ['ml', 1000], 'liters' => ['ml', 1000],
        'ml' => ['ml', 1], 'mls' => ['ml', 1],
        'pc' => ['pcs', 1], 'pcs' => ['pcs', 1], 'piece' => ['pcs', 1], 'pieces' => ['pcs', 1],
        'tea bags' => ['pcs', 1], 'teabags' => ['pcs', 1], 'bags' => ['pcs', 1], 'sachets' => ['pcs', 1],
        'dozen' => ['pcs', 12],
    ];

    /** Words that describe packaging or marketing rather than the product itself. */
    private const NOISE_WORDS = [
        'a', 'an', 'the', 'of', 'and', 'with', 'for', 'in', 'by', 'to', 'pk', 'rs',
        'pack', 'packet', 'pouch', 'bottle', 'jar', 'tin', 'can', 'box', 'bag', 'carton', 'tetra', 'pet',
        'refill', 'sachet', 'new', 'free', 'offer', 'deal', 'imported', 'local', 'x',
    ];

    public function parse(string $name): array
    {
        $text = mb_strtolower($name);
        $text = str_replace(['&', '’', "'", '`'], [' and ', '', '', ''], $text);

        [$sizeValue, $sizeUnit, $unitLabel, $text] = $this->extractSize($text);

        $text = preg_replace('/[^a-z0-9\s]+/u', ' ', $text);
        $tokens = [];
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            if ($word === '' || is_numeric($word) || in_array($word, self::NOISE_WORDS, true)) {
                continue;
            }
            $tokens[] = $this->stem($word);
        }

        $brandToken = $tokens[0] ?? null;
        $tokens = array_values(array_unique($tokens));
        $sorted = $tokens;
        sort($sorted);

        $sizePart = $sizeValue !== null ? '|'.$this->formatNumber($sizeValue).$sizeUnit : '';

        return [
            'tokens' => $sorted,
            'key' => implode(' ', $sorted).$sizePart,
            'brand' => $brandToken ? ucfirst($brandToken) : null,
            'size_value' => $sizeValue,
            'size_unit' => $sizeUnit,
            'unit_label' => $unitLabel,
        ];
    }

    /** Make a SHOUTING TITLE readable without touching normal titles. */
    public function displayName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name !== '' && mb_strtoupper($name) === $name) {
            $name = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);
            // keep units lowercase-ish: "5Kg" -> "5kg", "500Ml" -> "500ml"
            $name = preg_replace_callback('/(\d\s?)(Kg|Gm|Gms|G|Ml|Ltr|Pcs)\b/', fn ($m) => $m[1].strtolower($m[2]), $name);
        }

        return $name;
    }

    private function extractSize(string $text): array
    {
        $aliases = array_keys(self::UNITS);
        usort($aliases, fn ($a, $b) => strlen($b) - strlen($a)); // longest first
        $unitPattern = implode('|', array_map(fn ($u) => preg_quote($u, '/'), $aliases));

        $sizeValue = null;
        $sizeUnit = null;
        $unitLabel = null;
        $count = null;
        $num = '(\d+(?:\.\d+)?)';

        // Multipacks written next to the size: "3 x 1kg", "3×1kg", "1kg x 3".
        // ("3X 1 Kg" without a space is usually a product-line name, so it is not treated as a pack.)
        if (preg_match('/\b(\d+)\s+x\s+'.$num.'\s*('.$unitPattern.')\b|\b(\d+)\s*×\s*'.$num.'\s*('.$unitPattern.')\b/u', $text, $m)) {
            $count = (int) ($m[1] !== '' ? $m[1] : $m[4]);
            [$amount, $alias] = $m[1] !== '' ? [$m[2], $m[3]] : [$m[5], $m[6]];
            $text = str_replace($m[0], ' ', $text);
        } elseif (preg_match('/'.$num.'\s*('.$unitPattern.')\s*(?:x|×)\s*(\d+)\b/u', $text, $m)) {
            [$amount, $alias, $count] = [$m[1], $m[2], (int) $m[3]];
            $text = str_replace($m[0], ' ', $text);
        } elseif (preg_match('/'.$num.'\s*('.$unitPattern.')\b/u', $text, $m)) {
            [$amount, $alias] = [$m[1], $m[2]];
            $text = str_replace($m[0], ' ', $text);
        }

        if (isset($alias)) {
            [$base, $multiplier] = self::UNITS[$alias];
            $sizeValue = round((float) $amount * $multiplier, 3);
            $sizeUnit = $base;
            $unitLabel = $this->formatNumber((float) $amount).' '.$this->unitLabel($alias);
        }

        if (preg_match('/pack\s+of\s+(\d+)/', $text, $p)) {
            $count = (int) $p[1];
            $text = str_replace($p[0], ' ', $text);
        }

        if ($count && $count > 1) {
            $text .= ' multipack'.$count;
            if ($sizeValue !== null) {
                $sizeValue = round($sizeValue * $count, 3);
                $unitLabel .= ' × '.$count;
            }
        }

        return [$sizeValue, $sizeUnit, $unitLabel, $text];
    }

    private function unitLabel(string $alias): string
    {
        [$base, $multiplier] = self::UNITS[$alias];

        return match (true) {
            $base === 'g' && $multiplier == 1000 => 'kg',
            $base === 'g' => 'g',
            $base === 'ml' && $multiplier == 1000 => 'L',
            $base === 'ml' => 'ml',
            $alias === 'dozen' => 'dozen',
            in_array($alias, ['tea bags', 'teabags', 'bags'], true) => 'bags',
            default => 'pcs',
        };
    }

    /** Very small English stemmer: "biscuits" -> "biscuit", "noodles" -> "noodle". */
    private function stem(string $word): string
    {
        if (strlen($word) > 4 && str_ends_with($word, 'ies')) {
            return substr($word, 0, -3).'y';
        }
        if (strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    private function formatNumber(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }
}
