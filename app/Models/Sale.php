<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Penjualan di kasir (selalu tunai).
#[Fillable([
    'number', 'user_id', 'total', 'paid_amount', 'change_amount',
    'total_cost', 'status', 'voided_at', 'voided_by', 'void_reason',
])]
class Sale extends Model
{
    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'total_cost' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function isVoided(): bool
    {
        return $this->status === SaleStatus::Dibatalkan;
    }

    /**
     * Penjualan yang tidak dibatalkan (dipakai di laporan).
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->where('status', SaleStatus::Selesai);
    }
}
