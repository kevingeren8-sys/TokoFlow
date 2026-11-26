<?php

namespace App\Services;

use App\Models\Payable;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Pengingat untuk lonceng navbar, halaman Pengingat, dan dashboard:
 * produk stok menipis, serta utang/piutang yang segera atau sudah lewat jatuh tempo.
 */
class ReminderService
{
    /**
     * @return Collection<int, Product>
     */
    public function lowStockProducts(?int $limit = null): Collection
    {
        return Product::where('is_active', true)
            ->lowStock()
            ->orderBy('stock')
            ->orderBy('name')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();
    }

    /**
     * @return Collection<int, Payable>
     */
    public function duePayables(?int $limit = null): Collection
    {
        return Payable::with(['supplier', 'purchase'])
            ->needsReminder()
            ->orderBy('due_date')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();
    }

    /**
     * @return Collection<int, Receivable>
     */
    public function dueReceivables(?int $limit = null): Collection
    {
        return Receivable::with(['customer', 'sale'])
            ->needsReminder()
            ->orderBy('due_date')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();
    }

    /**
     * Isi lonceng navbar. Kasir hanya melihat stok menipis,
     * karena halaman utang/piutang khusus admin.
     */
    public function bellFor(User $user): array
    {
        $lowStockCount = Product::where('is_active', true)->lowStock()->count();

        if (! $user->isAdmin()) {
            return [
                'total' => $lowStockCount,
                'low_stock_count' => $lowStockCount,
                'payables' => collect(),
                'payables_count' => 0,
                'receivables' => collect(),
                'receivables_count' => 0,
            ];
        }

        $payablesCount = Payable::needsReminder()->count();
        $receivablesCount = Receivable::needsReminder()->count();

        return [
            'total' => $lowStockCount + $payablesCount + $receivablesCount,
            'low_stock_count' => $lowStockCount,
            'payables' => $this->duePayables(3),
            'payables_count' => $payablesCount,
            'receivables' => $this->dueReceivables(3),
            'receivables_count' => $receivablesCount,
        ];
    }
}
