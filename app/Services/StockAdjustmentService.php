<?php

namespace App\Services;

use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public function __construct(private StockService $stockService) {}

    public function create(array $data, User $user): StockAdjustment
    {
        return DB::transaction(function () use ($data, $user) {
            // Stok sistem dibaca saat baris produk terkunci, bukan dari angka di form.
            $product = $this->stockService->lockProduct($data['product_id']);
            $difference = $data['counted_stock'] - $product->stock;

            if ($difference === 0) {
                throw ValidationException::withMessages([
                    'counted_stock' => "Stok {$product->name} sudah sesuai ({$product->stock} {$product->unit}), tidak ada yang diubah.",
                ]);
            }

            // Stok bertambah: batch baru memakai modal terakhir, atau modal yang diisi admin
            // kalau produk ini belum pernah punya barang masuk.
            $unitCost = null;
            if ($difference > 0) {
                $unitCost = $product->lastCost() ?? $data['unit_cost'] ?? null;

                if ($unitCost === null) {
                    throw ValidationException::withMessages([
                        'unit_cost' => 'Produk ini belum punya modal. Isi modal per unit untuk stok yang bertambah.',
                    ]);
                }
            }

            $adjustment = StockAdjustment::create([
                'number' => DocumentNumber::next(StockAdjustment::class, 'SO'),
                'product_id' => $product->id,
                'system_stock' => $product->stock,
                'counted_stock' => $data['counted_stock'],
                'difference' => $difference,
                'unit_cost' => $unitCost,
                'user_id' => $user->id,
                'note' => $data['note'] ?? null,
            ]);

            $this->stockService->applyAdjustment($adjustment, $user);

            return $adjustment;
        });
    }
}
