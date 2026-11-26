<?php

namespace Tests\Concerns;

use App\Models\Customer;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;

// Bantuan untuk test: buat utang dan piutang lewat alur sungguhan (barang masuk tempo dan penjualan kredit).
trait CreatesDebts
{
    use CreatesStock;

    protected function createPayable(int $total, string $dueDate, string $purchaseDate = '2026-11-01', string $supplierName = 'CV Sumber Rejeki'): Payable
    {
        $purchase = app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create(['name' => $supplierName])->id,
            'purchase_date' => $purchaseDate,
            'payment_type' => 'tempo',
            'due_date' => $dueDate,
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1, 'unit_cost' => $total]],
        ], User::factory()->admin()->create());

        return $purchase->payable;
    }

    protected function createReceivable(int $total, ?string $dueDate = null, string $customerName = 'Bu Sari'): Receivable
    {
        $product = Product::factory()->create(['selling_price' => $total]);
        $this->receiveStock($product, 5, 1);

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_type' => 'kredit',
            'customer_id' => Customer::factory()->create(['name' => $customerName])->id,
            'due_date' => $dueDate,
        ], User::factory()->create());

        return $sale->receivable;
    }
}
