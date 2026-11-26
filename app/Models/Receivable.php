<?php

namespace App\Models;

use App\Enums\DebtStatus;
use App\Models\Concerns\HasDueDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Piutang: pelanggan berutang ke toko.
#[Fillable(['customer_id', 'sale_id', 'amount', 'paid_amount', 'due_date', 'status'])]
class Receivable extends Model
{
    use HasDueDate;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'due_date' => 'date',
            'status' => DebtStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReceivablePayment::class)->orderBy('payment_date')->orderBy('id');
    }
}
