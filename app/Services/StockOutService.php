<?php

namespace App\Services;

use App\Models\StockOut;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockOutService
{
    public function __construct(private StockService $stockService) {}

    public function create(array $data, User $user): StockOut
    {
        return DB::transaction(function () use ($data, $user) {
            $stockOut = StockOut::create([
                'number' => DocumentNumber::next(StockOut::class, 'BK'),
                'product_id' => $data['product_id'],
                'quantity' => $data['quantity'],
                'reason' => $data['reason'],
                'out_date' => $data['out_date'],
                'user_id' => $user->id,
                'note' => $data['note'] ?? null,
            ]);

            // Kalau stok tidak cukup, StockService melempar error dan semua dibatalkan.
            $this->stockService->removeForStockOut($stockOut, $user);

            return $stockOut;
        });
    }
}
