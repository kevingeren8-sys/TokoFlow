<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class SaleVoidTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function sell(Product $product, int $quantity, array $payment = ['payment_type' => 'tunai', 'paid_amount' => 1000000]): Sale
    {
        return app(SaleService::class)->checkout(
            ['items' => [['product_id' => $product->id, 'quantity' => $quantity]]] + $payment,
            User::factory()->create(),
        );
    }

    public function test_void_returns_stock_to_the_exact_batches(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000, '2026-11-01');
        $this->receiveStock($product, 10, 2500, '2026-11-10');

        $sale = $this->sell($product, 8); // 5 dari batch lama + 3 dari batch baru
        [$oldBatch, $newBatch] = $product->batches()->orderBy('received_at')->get();
        $this->assertSame(0, $oldBatch->remaining);
        $this->assertSame(7, $newBatch->remaining);

        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => 'Salah input barang'])
            ->assertRedirect("/sales/{$sale->id}");

        $sale->refresh();
        $this->assertSame(SaleStatus::Dibatalkan, $sale->status);
        $this->assertSame($this->admin->id, $sale->voided_by);
        $this->assertSame('Salah input barang', $sale->void_reason);
        $this->assertNotNull($sale->voided_at);

        $this->assertSame(5, $oldBatch->fresh()->remaining);
        $this->assertSame(10, $newBatch->fresh()->remaining);
        $this->assertSame(15, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::SaleVoid->value,
            'quantity' => 8,
            'stock_after' => 15,
            'sale_id' => $sale->id,
        ]);
        $this->assertStockMatchesBatches($product);
    }

    public function test_void_cancels_the_receivable(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);

        $sale = $this->sell($product, 2, ['payment_type' => 'kredit', 'customer_id' => $customer->id]);

        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => 'Pelanggan batal'])
            ->assertSessionHasNoErrors();

        $this->assertSame(DebtStatus::Dibatalkan, $sale->receivable->fresh()->status);
    }

    public function test_void_is_blocked_when_receivable_is_partly_paid(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $sale = $this->sell($product, 2, ['payment_type' => 'kredit', 'customer_id' => $customer->id]);
        $sale->receivable->update(['paid_amount' => 1000]);

        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => 'Batal'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(SaleStatus::Selesai, $sale->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_sale_cannot_be_voided_twice(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $sale = $this->sell($product, 2);

        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => 'Pertama']);
        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => 'Kedua'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(5, $product->fresh()->stock); // tidak bertambah dua kali
        $this->assertSame(1, $product->stockMovements()->where('type', StockMovementType::SaleVoid)->count());
    }

    public function test_reason_is_required(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $sale = $this->sell($product, 2);

        $this->actingAs($this->admin)->post("/sales/{$sale->id}/void", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(SaleStatus::Selesai, $sale->fresh()->status);
    }

    public function test_kasir_cannot_void_even_own_sale(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_type' => 'tunai',
            'paid_amount' => 100000,
        ], $kasir);

        $this->actingAs($kasir)->post("/sales/{$sale->id}/void", ['reason' => 'Coba'])->assertForbidden();

        $this->assertSame(SaleStatus::Selesai, $sale->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_sale_cannot_be_edited_or_deleted(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $sale = $this->sell($product, 1);

        $this->actingAs($this->admin)->get("/sales/{$sale->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->put("/sales/{$sale->id}", [])->assertMethodNotAllowed();
        $this->actingAs($this->admin)->delete("/sales/{$sale->id}")->assertMethodNotAllowed();
    }
}
