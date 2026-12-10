<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceReport extends Model
{
    public const STATUSES = ['pending', 'resolved', 'rejected'];

    protected $fillable = ['user_id', 'store_product_id', 'description', 'reported_price', 'status', 'admin_note'];

    protected function casts(): array
    {
        return ['reported_price' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }
}
