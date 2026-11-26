<?php

namespace App\Models;

use App\Enums\StockOutReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'product_id', 'quantity', 'reason', 'out_date', 'total_cost', 'user_id', 'note'])]
class StockOut extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reason' => StockOutReason::class,
            'out_date' => 'date',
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
