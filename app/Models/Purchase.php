<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Barang masuk dari supplier (selalu lunas).
#[Fillable(['number', 'supplier_id', 'invoice_number', 'purchase_date', 'total', 'user_id', 'notes'])]
class Purchase extends Model
{
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'total' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
