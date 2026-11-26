<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\StockBatch;
use App\Models\StockBatchUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Satu-satunya tempat yang boleh mengubah stok produk. Ada 3 kejadian:
 *  1. Barang masuk  -> stok bertambah, dibuat batch baru dengan harga modalnya.
 *  2. Penjualan     -> stok berkurang, diambil dari batch paling lama (FIFO).
 *  3. Void penjualan -> stok kembali ke batch yang sama seperti saat dijual.
 * Setiap kejadian dicatat di stock_movements (riwayat stok).
 */
class StockService
{
    /**
     * 1. Barang masuk dari supplier: tambah satu batch baru dengan modalnya sendiri.
     */
    public function receive(PurchaseItem $item, string $receivedAt, User $user): StockBatch
    {
        return DB::transaction(function () use ($item, $receivedAt, $user) {
            $product = $this->lockProduct($item->product_id);

            $batch = StockBatch::create([
                'product_id' => $product->id,
                'purchase_item_id' => $item->id,
                'unit_cost' => $item->unit_cost,
                'initial_quantity' => $item->quantity,
                'remaining' => $item->quantity,
                'received_at' => $receivedAt,
            ]);

            $product->stock = $product->stock + $item->quantity;
            $product->save();

            $product->stockMovements()->create([
                'type' => StockMovementType::Purchase,
                'quantity' => $item->quantity,
                'stock_after' => $product->stock,
                'purchase_id' => $item->purchase_id,
                'user_id' => $user->id,
            ]);

            return $batch;
        });
    }

    /**
     * 2. Penjualan: ambil stok FIFO untuk satu baris penjualan.
     * Mengembalikan HPP (modal) dari barang yang terjual.
     */
    public function removeForSale(SaleItem $item, User $user): int
    {
        return DB::transaction(function () use ($item, $user) {
            $product = $this->lockProduct($item->product_id);

            if ($product->stock < $item->quantity) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$product->name} tidak cukup (sisa {$product->stock} {$product->unit}).",
                ]);
            }

            $totalCost = $this->takeFifo($product, $item);

            $product->stock = $product->stock - $item->quantity;
            $product->save();

            $product->stockMovements()->create([
                'type' => StockMovementType::Sale,
                'quantity' => -$item->quantity,
                'stock_after' => $product->stock,
                'sale_id' => $item->sale_id,
                'user_id' => $user->id,
            ]);

            return $totalCost;
        });
    }

    /**
     * 3. Void penjualan: kembalikan stok ke batch yang persis sama dengan saat dijual.
     */
    public function restoreForSaleVoid(SaleItem $item, User $user, string $reason): void
    {
        DB::transaction(function () use ($item, $user, $reason) {
            $product = $this->lockProduct($item->product_id);

            foreach ($item->batchUsages as $usage) {
                $batch = StockBatch::lockForUpdate()->findOrFail($usage->stock_batch_id);
                $batch->remaining = $batch->remaining + $usage->quantity;
                $batch->save();
            }

            $product->stock = $product->stock + $item->quantity;
            $product->save();

            $product->stockMovements()->create([
                'type' => StockMovementType::SaleVoid,
                'quantity' => $item->quantity,
                'stock_after' => $product->stock,
                'sale_id' => $item->sale_id,
                'user_id' => $user->id,
                'note' => $reason,
            ]);
        });
    }

    /**
     * Kunci baris produk supaya dua transaksi bersamaan tidak mengubah stok yang sama.
     */
    private function lockProduct(int $productId): Product
    {
        return Product::lockForUpdate()->findOrFail($productId);
    }

    /**
     * Ambil stok dari batch paling lama dulu (FIFO) untuk satu baris penjualan.
     * Setiap batch yang dipakai dicatat di stock_batch_usages (dipakai lagi saat void).
     * Mengembalikan total modal (HPP) barang yang diambil.
     */
    private function takeFifo(Product $product, SaleItem $item): int
    {
        $batches = $product->batches()->availableFifo()->lockForUpdate()->get();

        $stillNeeded = $item->quantity;
        $totalCost = 0;

        foreach ($batches as $batch) {
            if ($stillNeeded === 0) {
                break;
            }

            $taken = min($stillNeeded, $batch->remaining);

            $batch->remaining = $batch->remaining - $taken;
            $batch->save();

            StockBatchUsage::create([
                'stock_batch_id' => $batch->id,
                'sale_item_id' => $item->id,
                'quantity' => $taken,
                'unit_cost' => $batch->unit_cost,
            ]);

            $totalCost += $taken * $batch->unit_cost;
            $stillNeeded -= $taken;
        }

        // Seharusnya tidak terjadi, karena products.stock selalu sama dengan jumlah sisa batch.
        if ($stillNeeded > 0) {
            throw new LogicException("Batch stok produk {$product->id} tidak cukup, data stok tidak sinkron.");
        }

        return $totalCost;
    }
}
