<?php

namespace App\Services;

use App\Enums\DebtStatus;
use App\Enums\PaymentType;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private StockService $stockService) {}

    /**
     * Simpan barang masuk: header, baris barang, batch stok, dan utang kalau tempo.
     * Setelah disimpan, barang masuk tidak bisa diubah lagi.
     */
    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            // Total dihitung di server, tidak memakai angka dari browser.
            $total = 0;
            foreach ($data['items'] as $line) {
                $total += $line['quantity'] * $line['unit_cost'];
            }

            $purchase = Purchase::create([
                'number' => DocumentNumber::next(Purchase::class, 'BM'),
                'supplier_id' => $data['supplier_id'],
                'invoice_number' => $data['invoice_number'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'payment_type' => $data['payment_type'],
                'total' => $total,
                'user_id' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $item = $purchase->items()->create([
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'subtotal' => $line['quantity'] * $line['unit_cost'],
                ]);

                $this->stockService->receive($item, $data['purchase_date'], $user);
            }

            if ($purchase->payment_type === PaymentType::Tempo) {
                $purchase->payable()->create([
                    'supplier_id' => $purchase->supplier_id,
                    'amount' => $total,
                    'paid_amount' => 0,
                    'due_date' => $data['due_date'],
                    'status' => DebtStatus::BelumLunas,
                ]);
            }

            return $purchase;
        });
    }
}
