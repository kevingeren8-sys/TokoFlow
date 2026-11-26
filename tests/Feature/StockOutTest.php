<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class StockOutTest extends TestCase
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

    private function stockOutData(Product $product, array $overrides = []): array
    {
        return array_merge([
            'product_id' => $product->id,
            'quantity' => 1,
            'reason' => 'rusak',
            'out_date' => '2026-11-26',
            'note' => 'Kemasan sobek',
        ], $overrides);
    }

    public function test_stock_out_takes_oldest_batches_first_and_records_exact_cost(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 2800, '2026-11-01');
        $this->receiveStock($product, 10, 3000, '2026-11-10');

        $response = $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, [
            'quantity' => 15,
            'reason' => 'kedaluwarsa',
        ]));

        $stockOut = StockOut::firstOrFail();
        $response->assertRedirect("/stock-outs/{$stockOut->id}");

        $this->assertSame('BK-20261126-00001', $stockOut->number);
        $this->assertSame(10 * 2800 + 5 * 3000, $stockOut->total_cost);
        $this->assertSame(5, $product->fresh()->stock);

        // Batch lama habis, batch baru tersisa 5.
        $batches = $product->batches()->orderBy('received_at')->get();
        $this->assertSame(0, $batches[0]->remaining);
        $this->assertSame(5, $batches[1]->remaining);

        $this->assertDatabaseHas('stock_batch_usages', [
            'stock_out_id' => $stockOut->id, 'stock_batch_id' => $batches[0]->id, 'quantity' => 10, 'unit_cost' => 2800,
        ]);
        $this->assertDatabaseHas('stock_batch_usages', [
            'stock_out_id' => $stockOut->id, 'stock_batch_id' => $batches[1]->id, 'quantity' => 5, 'unit_cost' => 3000,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::StockOut->value,
            'quantity' => -15,
            'stock_after' => 5,
            'stock_out_id' => $stockOut->id,
        ]);

        $this->assertStockMatchesBatches($product);
    }

    public function test_stock_out_is_rejected_when_stock_is_not_enough(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 3, 2000);

        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['quantity' => 4]))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('stock_outs', 0);
        $this->assertDatabaseCount('stock_batch_usages', 0);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertStockMatchesBatches($product);
    }

    public function test_reason_must_be_valid(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 3, 2000);

        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['reason' => '']))
            ->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['reason' => 'dijual']))
            ->assertSessionHasErrors('reason');

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_quantity_and_date_are_validated(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 3, 2000);

        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['quantity' => 0]))
            ->assertSessionHasErrors('quantity');
        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['out_date' => '2026-11-27']))
            ->assertSessionHasErrors('out_date');

        $this->assertDatabaseCount('stock_outs', 0);
    }

    public function test_inactive_product_can_still_be_written_off(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 3, 2000);
        $product->update(['is_active' => false]);

        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['quantity' => 3]))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_admin_can_view_stock_out_pages(): void
    {
        $product = Product::factory()->create(['name' => 'Roti Tawar']);
        $this->receiveStock($product, 5, 12000);
        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product, ['quantity' => 2]));
        $stockOut = StockOut::firstOrFail();

        $this->actingAs($this->admin)->get('/stock-outs')->assertOk()->assertSee('Roti Tawar')->assertSee('Rp 24.000');
        $this->actingAs($this->admin)->get('/stock-outs/create')->assertOk();
        $this->actingAs($this->admin)->get("/stock-outs/{$stockOut->id}")->assertOk()->assertSee('Rp 24.000');
    }

    public function test_stock_out_cannot_be_edited_or_deleted(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);
        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product));
        $stockOut = StockOut::firstOrFail();

        $this->actingAs($this->admin)->get("/stock-outs/{$stockOut->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->delete("/stock-outs/{$stockOut->id}")->assertMethodNotAllowed();
    }

    public function test_kasir_cannot_access_stock_outs(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);
        $this->actingAs($this->admin)->post('/stock-outs', $this->stockOutData($product));
        $stockOut = StockOut::firstOrFail();

        $this->actingAs($kasir)->get('/stock-outs')->assertForbidden();
        $this->actingAs($kasir)->get('/stock-outs/create')->assertForbidden();
        $this->actingAs($kasir)->get("/stock-outs/{$stockOut->id}")->assertForbidden();
        $this->actingAs($kasir)->post('/stock-outs', $this->stockOutData($product, ['quantity' => 4]))->assertForbidden();

        $this->assertSame(4, $product->fresh()->stock);
    }
}
