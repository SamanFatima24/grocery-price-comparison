<?php

namespace Tests\Unit;

use App\Services\ProductNameNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProductNameNormalizerTest extends TestCase
{
    private ProductNameNormalizer $n;

    protected function setUp(): void
    {
        $this->n = new ProductNameNormalizer;
    }

    public static function sizes(): array
    {
        return [
            'kg' => ['Guard Supreme Basmati Rice 5KG', 5000, 'g', '5 kg'],
            'kg with space' => ['Sugar 1 Kg', 1000, 'g', '1 kg'],
            'decimal kg' => ['Naheed Rice Kashmira 2.5 KG', 2500, 'g', '2.5 kg'],
            'grams' => ['Tapal Danedar Tea 950g', 950, 'g', '950 g'],
            'gm' => ['Shan Biryani Masala 50 gm', 50, 'g', '50 g'],
            'litre' => ['Nestle MilkPak UHT Milk 1 Litre', 1000, 'ml', '1 L'],
            'ltr' => ['Dalda Cooking Oil 5 Ltr', 5000, 'ml', '5 L'],
            'ml' => ['Aquafina Water 500 ml', 500, 'ml', '500 ml'],
            'tea bags' => ['Lipton Yellow Label 100 Tea Bags', 100, 'pcs', '100 bags'],
            'no size' => ['Fresh Bread Large', null, null, null],
        ];
    }

    #[DataProvider('sizes')]
    public function test_it_extracts_the_pack_size(string $name, ?float $value, ?string $unit, ?string $label): void
    {
        $parsed = $this->n->parse($name);

        $this->assertSame($value, $parsed['size_value'] === null ? null : (float) $parsed['size_value']);
        $this->assertSame($unit, $parsed['size_unit']);
        $this->assertSame($label, $parsed['unit_label']);
    }

    public function test_multipacks_multiply_the_size_and_are_marked(): void
    {
        $pack = $this->n->parse('Naheed Rice Mota Special 1 KG - Pack of 3');
        $this->assertEquals(3000, $pack['size_value']);
        $this->assertContains('multipack3', $pack['tokens']);

        $x = $this->n->parse('Dalda Cooking Oil 3 x 1 Ltr');
        $this->assertEquals(3000, $x['size_value']);
        $this->assertSame('ml', $x['size_unit']);
    }

    public function test_a_product_line_name_like_3x_is_not_a_multipack(): void
    {
        $parsed = $this->n->parse('Ff Arome Rice Natural 3X 1 Kg');

        $this->assertEquals(1000, $parsed['size_value']);
        $this->assertNotContains('multipack3', $parsed['tokens']);
    }

    public function test_tokens_ignore_case_punctuation_word_order_and_packaging_words(): void
    {
        $a = $this->n->parse('GUARD Supreme Basmati Rice (Pouch) - 5 KG');
        $b = $this->n->parse('Guard Basmati Rice Supreme, 5kg');

        $this->assertSame($a['key'], $b['key']);
        $this->assertSame('Guard', $a['brand']);
    }

    public function test_simple_plurals_are_stemmed(): void
    {
        $this->assertSame($this->n->parse('Peek Freans Biscuits')['tokens'], $this->n->parse('peek frean biscuit')['tokens']);
    }

    public function test_display_name_tidies_all_caps_titles_only(): void
    {
        $this->assertSame('Harpic Toilet Cleaner 750 ml', $this->n->displayName('HARPIC TOILET CLEANER 750 ML'));
        $this->assertSame('Nestle MilkPak 1 Litre', $this->n->displayName('Nestle MilkPak 1 Litre'));
    }
}
