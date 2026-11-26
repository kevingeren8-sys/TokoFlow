<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_counted_less_than_system_takes_fifo(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 4, 2000, '2026-11-01');
        $this->receiveStock($product, 10, 2500, '2026-11-10');

        $response = $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => 8,
            'note' => 'Opname akhir bulan',
        ]);

        $adjustment = StockAdjustment::firstOrFail();
        $response->assertRedirect("/stock-adjustments/{$adjustment->id}");

        $this->assertSame('SO-20261126-00001', $adjustment->number);
        $this->assertSame(14, $adjustment->system_stock);
        $this->assertSame(-6, $adjustment->difference);
        $this->assertSame(4 * 2000 + 2 * 2500, $adjustment->total_cost);
        $this->assertSame(8, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Adjustment->value,
            'quantity' => -6,
            'stock_after' => 8,
            'stock_adjustment_id' => $adjustment->id,
        ]);
        $this->assertSame(2, $adjustment->batchUsages()->count());
        $this->assertStockMatchesBatches($product);
    }

    public function test_counted_more_than_system_adds_batch_at_latest_cost(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000, '2026-11-01');
        $this->receiveStock($product, 5, 2600, '2026-11-10');

        $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => 13,
            'unit_cost' => 1, // diabaikan, karena produk sudah punya modal terakhir
        ])->assertSessionHasNoErrors();

        $adjustment = StockAdjustment::firstOrFail();
        $this->assertSame(3, $adjustment->difference);
        $this->assertSame(2600, $adjustment->unit_cost);
        $this->assertSame(3 * 2600, $adjustment->total_cost);
        $this->assertSame(13, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'stock_adjustment_id' => $adjustment->id,
            'unit_cost' => 2600,
            'initial_quantity' => 3,
            'remaining' => 3,
        ]);
        $this->assertStockMatchesBatches($product);
    }

    public function test_increase_for_product_without_cost_needs_manual_cost(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => 5,
        ])->assertSessionHasErrors('unit_cost');

        $this->assertDatabaseCount('stock_adjustments', 0);

        $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => 5,
            'unit_cost' => 1500,
        ])->assertSessionHasNoErrors();

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(1500, $product->currentCost());
        $this->assertStockMatchesBatches($product);
    }

    public function test_no_difference_is_rejected(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);

        $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => 5,
        ])->assertSessionHasErrors('counted_stock');

        $this->assertDatabaseCount('stock_adjustments', 0);
    }

    public function test_counted_stock_cannot_be_negative(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post('/stock-adjustments', [
            'product_id' => $product->id,
            'counted_stock' => -1,
        ])->assertSessionHasErrors('counted_stock');
    }

    public function test_admin_can_view_adjustment_pages(): void
    {
        $product = Product::factory()->create(['name' => 'Kopi Kapal Api']);
        $this->receiveStock($product, 5, 2000);
        $this->actingAs($this->admin)->post('/stock-adjustments', ['product_id' => $product->id, 'counted_stock' => 4]);
        $adjustment = StockAdjustment::firstOrFail();

        $this->actingAs($this->admin)->get('/stock-adjustments')->assertOk()->assertSee('Kopi Kapal Api');
        $this->actingAs($this->admin)->get('/stock-adjustments/create')->assertOk();
        $this->actingAs($this->admin)->get("/stock-adjustments/{$adjustment->id}")->assertOk()->assertSee('Rp 2.000');
    }

    public function test_kasir_cannot_access_stock_adjustments(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 2000);
        $this->actingAs($this->admin)->post('/stock-adjustments', ['product_id' => $product->id, 'counted_stock' => 4]);
        $adjustment = StockAdjustment::firstOrFail();

        $this->actingAs($kasir)->get('/stock-adjustments')->assertForbidden();
        $this->actingAs($kasir)->get('/stock-adjustments/create')->assertForbidden();
        $this->actingAs($kasir)->get("/stock-adjustments/{$adjustment->id}")->assertForbidden();
        $this->actingAs($kasir)->post('/stock-adjustments', ['product_id' => $product->id, 'counted_stock' => 100])->assertForbidden();

        $this->assertSame(4, $product->fresh()->stock);
    }
}
