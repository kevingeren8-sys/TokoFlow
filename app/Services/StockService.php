<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\StockBatchUsage;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Satu-satunya tempat yang boleh mengubah stok produk.
 * Setiap perubahan: kunci baris produk, ubah products.stock, sesuaikan batch FIFO,
 * dan tulis satu baris stock_movements. Semuanya dalam satu DB transaction.
 */
class StockService
{
    /**
     * Barang masuk dari supplier: tambah satu batch baru dengan modalnya sendiri.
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
     * Penjualan: ambil stok FIFO untuk satu baris penjualan.
     * Mengembalikan HPP (modal) dari barang yang terjual.
     */
    public function removeForSale(SaleItem $item, User $user): int
    {
        return DB::transaction(function () use ($item, $user) {
            $product = $this->lockProduct($item->product_id);

            $this->ensureEnoughStock($product, $item->quantity);

            $totalCost = $this->takeFifo($product, $item->quantity, ['sale_item_id' => $item->id]);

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
     * Void penjualan: kembalikan stok ke batch yang persis sama dengan saat dijual.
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
     * Barang keluar (rusak, hilang, dll.): ambil stok FIFO dan simpan modalnya sebagai kerugian.
     */
    public function removeForStockOut(StockOut $stockOut, User $user): void
    {
        DB::transaction(function () use ($stockOut, $user) {
            $product = $this->lockProduct($stockOut->product_id);

            $this->ensureEnoughStock($product, $stockOut->quantity);

            $totalCost = $this->takeFifo($product, $stockOut->quantity, ['stock_out_id' => $stockOut->id]);

            $product->stock = $product->stock - $stockOut->quantity;
            $product->save();

            $product->stockMovements()->create([
                'type' => StockMovementType::StockOut,
                'quantity' => -$stockOut->quantity,
                'stock_after' => $product->stock,
                'stock_out_id' => $stockOut->id,
                'user_id' => $user->id,
                'note' => $stockOut->reason->label(),
            ]);

            $stockOut->update(['total_cost' => $totalCost]);
        });
    }

    /**
     * Stok opname: kurang = ambil FIFO, lebih = tambah batch baru dengan modal $adjustment->unit_cost.
     */
    public function applyAdjustment(StockAdjustment $adjustment, User $user): void
    {
        DB::transaction(function () use ($adjustment, $user) {
            $product = $this->lockProduct($adjustment->product_id);
            $difference = $adjustment->difference;

            if ($difference < 0) {
                $quantity = -$difference;
                $this->ensureEnoughStock($product, $quantity);
                $totalCost = $this->takeFifo($product, $quantity, ['stock_adjustment_id' => $adjustment->id]);
            } else {
                StockBatch::create([
                    'product_id' => $product->id,
                    'stock_adjustment_id' => $adjustment->id,
                    'unit_cost' => $adjustment->unit_cost,
                    'initial_quantity' => $difference,
                    'remaining' => $difference,
                    'received_at' => today(),
                ]);
                $totalCost = $difference * $adjustment->unit_cost;
            }

            $product->stock = $product->stock + $difference;
            $product->save();

            $product->stockMovements()->create([
                'type' => StockMovementType::Adjustment,
                'quantity' => $difference,
                'stock_after' => $product->stock,
                'stock_adjustment_id' => $adjustment->id,
                'user_id' => $user->id,
                'note' => $adjustment->note,
            ]);

            $adjustment->update(['total_cost' => $totalCost]);
        });
    }

    public function lockProduct(int $productId): Product
    {
        return Product::lockForUpdate()->findOrFail($productId);
    }

    public function ensureEnoughStock(Product $product, int $quantity): void
    {
        if ($product->stock < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$product->name} tidak cukup (sisa {$product->stock} {$product->unit}).",
            ]);
        }
    }

    /**
     * Ambil stok dari batch paling lama dulu (FIFO).
     * Setiap batch yang dipakai dicatat di stock_batch_usages.
     * Mengembalikan total modal (HPP) dari barang yang diambil.
     *
     * @param  array<string, int>  $usedBy  contoh: ['sale_item_id' => 5] atau ['stock_out_id' => 5]
     */
    private function takeFifo(Product $product, int $quantity, array $usedBy): int
    {
        $batches = $product->batches()->availableFifo()->lockForUpdate()->get();

        $stillNeeded = $quantity;
        $totalCost = 0;

        foreach ($batches as $batch) {
            if ($stillNeeded === 0) {
                break;
            }

            $taken = min($stillNeeded, $batch->remaining);

            $batch->remaining = $batch->remaining - $taken;
            $batch->save();

            StockBatchUsage::create(array_merge($usedBy, [
                'stock_batch_id' => $batch->id,
                'quantity' => $taken,
                'unit_cost' => $batch->unit_cost,
            ]));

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
