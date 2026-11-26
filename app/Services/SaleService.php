<?php

namespace App\Services;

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
     * Checkout di kasir (tunai). Semua langkah dalam satu transaction:
     * kunci produk, cek stok, hitung total dari harga di database,
     * buat penjualan + baris (snapshot nama & harga), lalu ambil stok FIFO.
     *
     * @param  array{items: array<int, array{product_id: int, quantity: int}>, paid_amount: int}  $data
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

            $paidAmount = (int) $data['paid_amount'];
            if ($paidAmount < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Uang yang dibayar kurang dari total (Rp '.number_format($total, 0, ',', '.').').',
                ]);
            }

            $sale = Sale::create([
                'number' => DocumentNumber::next(Sale::class, 'INV'),
                'user_id' => $user->id,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $total,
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

            return $sale;
        });
    }

    /**
     * Void (batalkan) penjualan: stok kembali ke batch asalnya.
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

            return $sale;
        });
    }
}
