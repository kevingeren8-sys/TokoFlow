<?php

namespace App\Services;

use App\Enums\DebtStatus;
use App\Enums\SalePaymentType;
use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stockService) {}

    /**
     * Checkout di kasir. Semua langkah dalam satu transaction:
     * kunci produk, cek stok, buat penjualan + baris (snapshot nama & harga),
     * ambil stok FIFO, lalu buat piutang kalau kredit.
     *
     * @param  array{items: array<int, array{product_id: int, quantity: int}>, payment_type: string, paid_amount?: int|null, customer_id?: int|null, due_date?: string|null}  $data
     */
    public function checkout(array $data, User $user): Sale
    {
        // Produk yang sama di beberapa baris digabung jadi satu baris.
        $quantities = collect($data['items'])
            ->groupBy('product_id')
            ->map(fn ($lines) => $lines->sum('quantity'))
            ->sortKeys();

        return DB::transaction(function () use ($data, $user, $quantities) {
            // Kunci produk berurutan menurut id supaya dua kasir tidak saling menunggu (deadlock).
            $products = Product::whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId];

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} sudah tidak dijual.",
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak cukup (sisa {$product->stock} {$product->unit}).",
                    ]);
                }

                // Harga selalu dari database, bukan dari browser.
                $total += $product->selling_price * $quantity;
            }

            $paymentType = SalePaymentType::from($data['payment_type']);
            $paidAmount = 0;
            $changeAmount = 0;

            if ($paymentType === SalePaymentType::Tunai) {
                $paidAmount = (int) $data['paid_amount'];

                if ($paidAmount < $total) {
                    throw ValidationException::withMessages([
                        'paid_amount' => 'Uang yang dibayar kurang dari total (Rp '.number_format($total, 0, ',', '.').').',
                    ]);
                }

                $changeAmount = $paidAmount - $total;
            }

            $sale = Sale::create([
                'number' => DocumentNumber::next(Sale::class, 'INV'),
                'user_id' => $user->id,
                'customer_id' => $paymentType === SalePaymentType::Kredit ? $data['customer_id'] : null,
                'payment_type' => $paymentType,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'status' => SaleStatus::Selesai,
            ]);

            $totalCost = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId];

                $item = $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->code,
                    'unit' => $product->unit,
                    'unit_price' => $product->selling_price,
                    'quantity' => $quantity,
                    'subtotal' => $product->selling_price * $quantity,
                ]);

                $itemCost = $this->stockService->removeForSale($item, $user);
                $item->update(['total_cost' => $itemCost]);
                $totalCost += $itemCost;
            }

            $sale->update(['total_cost' => $totalCost]);

            if ($paymentType === SalePaymentType::Kredit) {
                $sale->receivable()->create([
                    'customer_id' => $sale->customer_id,
                    'amount' => $total,
                    'paid_amount' => 0,
                    'due_date' => $data['due_date'] ?? today()->addDays(config('toko.receivable_days')),
                    'status' => DebtStatus::BelumLunas,
                ]);
            }

            return $sale;
        });
    }

    /**
     * Void (batalkan) penjualan: stok kembali ke batch asalnya dan piutangnya dibatalkan.
     * Penjualan tidak dihapus, hanya ditandai "dibatalkan".
     */
    public function void(Sale $sale, string $reason, User $admin): Sale
    {
        return DB::transaction(function () use ($sale, $reason, $admin) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->isVoided()) {
                throw ValidationException::withMessages([
                    'reason' => 'Penjualan ini sudah dibatalkan.',
                ]);
            }

            $receivable = $sale->receivable;
            if ($receivable && $receivable->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'reason' => 'Piutang penjualan ini sudah dibayar sebagian, jadi tidak bisa dibatalkan.',
                ]);
            }

            $items = $sale->items()->with('batchUsages')->orderBy('product_id')->get();
            foreach ($items as $item) {
                $this->stockService->restoreForSaleVoid($item, $admin, $reason);
            }

            $sale->update([
                'status' => SaleStatus::Dibatalkan,
                'voided_at' => now(),
                'voided_by' => $admin->id,
                'void_reason' => $reason,
            ]);

            $receivable?->update(['status' => DebtStatus::Dibatalkan]);

            return $sale;
        });
    }
}
