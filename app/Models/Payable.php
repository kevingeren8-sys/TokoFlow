<?php

namespace App\Models;

use App\Enums\DebtStatus;
use App\Models\Concerns\HasDueDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Utang toko ke supplier.
#[Fillable(['supplier_id', 'purchase_id', 'amount', 'paid_amount', 'due_date', 'status'])]
class Payable extends Model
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayablePayment::class)->orderBy('payment_date')->orderBy('id');
    }
}
