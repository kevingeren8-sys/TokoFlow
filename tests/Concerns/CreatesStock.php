<?php

namespace Tests\Concerns;

use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;

// Bantuan untuk test: isi stok lewat barang masuk sungguhan (jadi batch FIFO ikut terbentuk).
trait CreatesStock
{
    protected function receiveStock(Product $product, int $quantity, int $unitCost, string $date = '2026-11-01'): void
    {
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'purchase_date' => $date,
            'payment_type' => 'lunas',
            'items' => [['product_id' => $product->id, 'quantity' => $quantity, 'unit_cost' => $unitCost]],
        ], User::factory()->admin()->create());
    }

    protected function assertStockMatchesBatches(Product $product): void
    {
        $this->assertSame(
            (int) StockBatch::where('product_id', $product->id)->sum('remaining'),
            $product->fresh()->stock,
            'products.stock harus sama dengan jumlah sisa batch.'
        );
    }
}
