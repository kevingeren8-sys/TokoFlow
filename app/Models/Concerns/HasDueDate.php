<?php

namespace App\Models\Concerns;

use App\Enums\DebtStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan bersama untuk utang (Payable) dan piutang (Receivable):
 * sisa tagihan, lewat jatuh tempo, dan segera jatuh tempo.
 */
trait HasDueDate
{
    public function remaining(): int
    {
        return $this->amount - $this->paid_amount;
    }

    public function isUnpaid(): bool
    {
        return $this->status === DebtStatus::BelumLunas;
    }

    /**
     * Lewat jatuh tempo: tanggal jatuh tempo sudah lewat dan belum lunas.
     */
    public function isOverdue(): bool
    {
        return $this->isUnpaid() && $this->due_date->isBefore(today());
    }

    /**
     * Segera jatuh tempo: belum lunas dan jatuh tempo hari ini sampai beberapa hari ke depan.
     */
    public function isDueSoon(): bool
    {
        return $this->isUnpaid()
            && ! $this->isOverdue()
            && $this->due_date->lte(today()->addDays(config('toko.due_soon_days')));
    }

    public function scopeUnpaid(Builder $query): void
    {
        $query->where('status', DebtStatus::BelumLunas);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->unpaid()->whereDate('due_date', '<', today());
    }

    public function scopeDueSoon(Builder $query): void
    {
        $query->unpaid()
            ->whereDate('due_date', '>=', today())
            ->whereDate('due_date', '<=', today()->addDays(config('toko.due_soon_days')));
    }

    /**
     * Perlu diingatkan: segera jatuh tempo atau sudah lewat.
     */
    public function scopeNeedsReminder(Builder $query): void
    {
        $query->unpaid()->whereDate('due_date', '<=', today()->addDays(config('toko.due_soon_days')));
    }
}
