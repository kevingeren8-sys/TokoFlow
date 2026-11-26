<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'product_id', 'system_stock', 'counted_stock', 'difference', 'unit_cost', 'total_cost', 'user_id', 'note'])]
class StockAdjustment extends Model
{
    protected function casts(): array
    {
        return [
            'system_stock' => 'integer',
            'counted_stock' => 'integer',
            'difference' => 'integer',
            'unit_cost' => 'integer',
            'total_cost' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function batchUsages(): HasMany
    {
        return $this->hasMany(StockBatchUsage::class);
    }
}
