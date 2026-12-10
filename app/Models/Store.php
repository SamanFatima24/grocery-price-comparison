<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id', 'store_name', 'slug', 'address', 'contact', 'website', 'logo_url',
        'is_active', 'scraper', 'scraper_config', 'last_scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'scraper_config' => 'array',
            'last_scraped_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'store_products')
            ->withPivot(['id', 'price', 'availability', 'updated_at']);
    }

    public function scrapeRuns(): HasMany
    {
        return $this->hasMany(ScrapeRun::class);
    }

    public function isScraped(): bool
    {
        return ! empty($this->scraper);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
