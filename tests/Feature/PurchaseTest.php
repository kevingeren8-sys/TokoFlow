<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    private User $admin;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->admin = User::factory()->admin()->create();
        $this->supplier = Supplier::factory()->create();
    }

    private function purchaseData(array $items, array $overrides = []): array
    {
        return array_merge([
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'FK-001',
            'purchase_date' => '2026-11-26',
            'payment_type' => 'lunas',
            'items' => $items,
        ], $overrides);
    }

    public function test_paid_purchase_adds_stock_batches_and_movements(): void
    {
        $indomie = Product::factory()->create(['selling_price' => 3500]);
        $aqua = Product::factory()->create(['selling_price' => 4000]);

        $response = $this->actingAs($this->admin)->post('/purchases', $this->purchaseData([
            ['product_id' => $indomie->id, 'quantity' => 40, 'unit_cost' => 2800],
            ['product_id' => $aqua->id, 'quantity' => 24, 'unit_cost' => 3000],
        ]));

        $purchase = Purchase::firstOrFail();
        $response->assertRedirect("/purchases/{$purchase->id}");

        $this->assertSame('BM-20261126-00001', $purchase->number);
        $this->assertSame(40 * 2800 + 24 * 3000, $purchase->total);
        $this->assertNull($purchase->payable);

        $this->assertSame(40, $indomie->fresh()->stock);
        $this->assertSame(24, $aqua->fresh()->stock);

        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $indomie->id,
            'unit_cost' => 2800,
            'initial_quantity' => 40,
            'remaining' => 40,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $indomie->id,
            'type' => StockMovementType::Purchase->value,
            'quantity' => 40,
            'stock_after' => 40,
            'purchase_id' => $purchase->id,
            'user_id' => $this->admin->id,
        ]);

        $this->assertStockMatchesBatches($indomie);
        $this->assertStockMatchesBatches($aqua);
    }

    public function test_second_purchase_creates_new_batch_and_keeps_fifo_cost(): void
    {
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 2800]],
            ['purchase_date' => '2026-11-20'],
        ));
        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 3000]],
        ));

        $product->refresh();
        $this->assertSame(15, $product->stock);
        $this->assertSame(2, $product->batches()->count());
        $this->assertSame(2800, $product->currentCost()); // batch tertua dulu
        $this->assertSame(3000, $product->lastCost());
        $this->assertSame('BM-20261126-00002', Purchase::latest('id')->value('number'));
        $this->assertStockMatchesBatches($product);
    }

    public function test_tempo_purchase_creates_payable(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 2000]],
            ['payment_type' => 'tempo', 'due_date' => '2026-12-26'],
        ))->assertSessionHasNoErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertDatabaseHas('payables', [
            'purchase_id' => $purchase->id,
            'supplier_id' => $this->supplier->id,
            'amount' => 20000,
            'paid_amount' => 0,
            'status' => DebtStatus::BelumLunas->value,
        ]);
        $this->assertSame('2026-12-26', $purchase->payable->due_date->toDateString());
    }

    public function test_tempo_purchase_requires_due_date_not_before_purchase_date(): void
    {
        $product = Product::factory()->create();
        $items = [['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 1000]];

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData($items, ['payment_type' => 'tempo']))
            ->assertSessionHasErrors('due_date');

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData($items, [
            'payment_type' => 'tempo',
            'due_date' => '2026-11-25',
        ]))->assertSessionHasErrors('due_date');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_total_is_calculated_on_the_server(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => 1500, 'subtotal' => 1]],
            ['total' => 1],
        ));

        $this->assertSame(4500, Purchase::firstOrFail()->total);
    }

    public function test_invalid_purchases_are_rejected_and_nothing_is_saved(): void
    {
        $product = Product::factory()->create();
        $inactiveProduct = Product::factory()->inactive()->create();
        $inactiveSupplier = Supplier::factory()->inactive()->create();

        $cases = [
            'tanpa barang' => [$this->purchaseData([]), 'items'],
            'qty nol' => [$this->purchaseData([['product_id' => $product->id, 'quantity' => 0, 'unit_cost' => 1000]]), 'items.0.quantity'],
            'modal negatif' => [$this->purchaseData([['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => -5]]), 'items.0.unit_cost'],
            'modal desimal' => [$this->purchaseData([['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => '100.5']]), 'items.0.unit_cost'],
            'produk nonaktif' => [$this->purchaseData([['product_id' => $inactiveProduct->id, 'quantity' => 1, 'unit_cost' => 1000]]), 'items.0.product_id'],
            'supplier nonaktif' => [$this->purchaseData([['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 1000]], ['supplier_id' => $inactiveSupplier->id]), 'supplier_id'],
            'tanggal masa depan' => [$this->purchaseData([['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 1000]], ['purchase_date' => '2026-11-27']), 'purchase_date'],
        ];

        foreach ($cases as $name => [$data, $errorField]) {
            $this->actingAs($this->admin)->post('/purchases', $data)->assertSessionHasErrors($errorField);
        }

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('stock_batches', 0);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_purchase_cannot_be_edited_or_deleted(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 1000]],
        ));
        $purchase = Purchase::firstOrFail();

        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->put("/purchases/{$purchase->id}", [])->assertMethodNotAllowed();
        $this->actingAs($this->admin)->delete("/purchases/{$purchase->id}")->assertMethodNotAllowed();

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_admin_can_view_purchase_pages(): void
    {
        $product = Product::factory()->create(['name' => 'Gula Pasir 1kg']);
        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 15000]],
        ));
        $purchase = Purchase::firstOrFail();

        $this->actingAs($this->admin)->get('/purchases')->assertOk()->assertSee($purchase->number);
        $this->actingAs($this->admin)->get('/purchases/create')->assertOk();
        $this->actingAs($this->admin)->get("/purchases/{$purchase->id}")
            ->assertOk()
            ->assertSee('Gula Pasir 1kg')
            ->assertSee('Rp 75.000');
    }

    public function test_warning_when_selling_price_is_below_new_cost(): void
    {
        $product = Product::factory()->create(['name' => 'Minyak Goreng', 'selling_price' => 15000]);

        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 16000]],
        ))->assertSessionHas('below_cost_products', [['id' => $product->id, 'name' => 'Minyak Goreng']]);
    }

    public function test_kasir_cannot_access_purchases(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 1000]],
        ));
        $purchase = Purchase::firstOrFail();

        $this->actingAs($kasir)->get('/purchases')->assertForbidden();
        $this->actingAs($kasir)->get('/purchases/create')->assertForbidden();
        $this->actingAs($kasir)->get("/purchases/{$purchase->id}")->assertForbidden();
        $this->actingAs($kasir)->post('/purchases', $this->purchaseData(
            [['product_id' => $product->id, 'quantity' => 100, 'unit_cost' => 1000]],
        ))->assertForbidden();

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('purchases', 1);
    }
}
