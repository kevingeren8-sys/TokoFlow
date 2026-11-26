<?php

namespace App\Models;

use App\Enums\SalePaymentType;
use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'number', 'user_id', 'customer_id', 'payment_type', 'total', 'paid_amount', 'change_amount',
    'total_cost', 'status', 'voided_at', 'voided_by', 'void_reason',
])]
class Sale extends Model
{
    protected function casts(): array
    {
        return [
            'payment_type' => SalePaymentType::class,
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function receivable(): HasOne
    {
        return $this->hasOne(Receivable::class);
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
