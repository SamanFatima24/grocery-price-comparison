<?php

namespace App\Models;

use App\Services\ProductNameNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'product_name', 'brand', 'unit', 'size_value', 'size_unit', 'match_key', 'image_url',
    ];

    protected function casts(): array
    {
        return ['size_value' => 'float'];
    }

    protected static function booted(): void
    {
        // Keep the normalised matching data in sync whenever a product is saved.
        static::saving(function (Product $product) {
            if ($product->isDirty('product_name') || $product->match_key === null) {
                $parsed = app(ProductNameNormalizer::class)->parse($product->product_name);
                $product->match_key = $parsed['key'];
                $product->brand = $parsed['brand'];
                if ($product->size_value === null && $parsed['size_value'] !== null) {
                    $product->size_value = $parsed['size_value'];
                    $product->size_unit = $parsed['size_unit'];
                }
                if (empty($product->unit) && $parsed['unit_label']) {
                    $product->unit = $parsed['unit_label'];
                }
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    /** Store listings that are available and come from active stores. */
    public function offers(): HasMany
    {
        return $this->hasMany(StoreProduct::class)
            ->where('availability', true)
            ->whereHas('store', fn ($q) => $q->where('is_active', true));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        // Every word must appear in the name or brand (e.g. "basmati 5kg").
        foreach (preg_split('/\s+/', $term) as $word) {
            $query->where(function (Builder $q) use ($word) {
                $q->where('product_name', 'like', "%{$word}%")
                    ->orWhere('brand', 'like', "%{$word}%");
            });
        }

        return $query;
    }
}
