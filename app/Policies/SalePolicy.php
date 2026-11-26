<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    /**
     * Admin boleh melihat semua penjualan, kasir hanya penjualannya sendiri.
     */
    public function view(User $user, Sale $sale): bool
    {
        return $user->isAdmin() || $sale->user_id === $user->id;
    }

    /**
     * Hanya admin yang boleh membatalkan (void) penjualan.
     */
    public function void(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }
}
