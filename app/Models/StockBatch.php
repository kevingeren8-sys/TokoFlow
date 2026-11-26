<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'purchase_item_id', 'stock_adjustment_id', 'unit_cost', 'initial_quantity', 'remaining', 'received_at'])]
class StockBatch extends Model
{
    protected function casts(): array
    {
        return [
            'unit_cost' => 'integer',
            'initial_quantity' => 'integer',
            'remaining' => 'integer',
            'received_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    /**
     * Batch yang masih ada sisa stoknya, urut dari yang paling lama (FIFO).
     */
    public function scopeAvailableFifo(Builder $query): void
    {
        $query->where('remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id');
    }
}
