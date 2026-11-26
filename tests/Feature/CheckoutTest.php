<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');
        $this->kasir = User::factory()->create();
    }

    public function test_cash_sale_reduces_stock_fifo_and_saves_snapshot(): void
    {
        $indomie = Product::factory()->create(['name' => 'Indomie Goreng', 'code' => '089686010947', 'unit' => 'bungkus', 'selling_price' => 3500]);
        $this->receiveStock($indomie, 10, 2800, '2026-11-01');
        $this->receiveStock($indomie, 10, 3000, '2026-11-10');

        $response = $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $indomie->id, 'quantity' => 12]],
            'payment_type' => 'tunai',
            'paid_amount' => 50000,
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect("/sales/{$sale->id}/receipt");

        $this->assertSame('INV-20261126-00001', $sale->number);
        $this->assertSame($this->kasir->id, $sale->user_id);
        $this->assertSame(SaleStatus::Selesai, $sale->status);
        $this->assertSame(42000, $sale->total);
        $this->assertSame(50000, $sale->paid_amount);
        $this->assertSame(8000, $sale->change_amount);
        $this->assertSame(10 * 2800 + 2 * 3000, $sale->total_cost); // HPP FIFO
        $this->assertNull($sale->customer_id);
        $this->assertNull($sale->receivable);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $indomie->id,
            'product_name' => 'Indomie Goreng',
            'product_code' => '089686010947',
            'unit' => 'bungkus',
            'unit_price' => 3500,
            'quantity' => 12,
            'subtotal' => 42000,
            'total_cost' => 34000,
        ]);

        $this->assertSame(8, $indomie->fresh()->stock);
        $this->assertSame(2, $sale->items->first()->batchUsages()->count());
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $indomie->id,
            'type' => StockMovementType::Sale->value,
            'quantity' => -12,
            'stock_after' => 8,
            'sale_id' => $sale->id,
        ]);
        $this->assertStockMatchesBatches($indomie);
    }

    public function test_snapshot_stays_the_same_after_product_changes(): void
    {
        $product = Product::factory()->create(['name' => 'Teh Botol', 'selling_price' => 5000]);
        $this->receiveStock($product, 5, 3500);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_type' => 'tunai',
            'paid_amount' => 5000,
        ]);

        $product->update(['name' => 'Teh Botol Sosro 450ml', 'selling_price' => 6000]);

        $item = Sale::firstOrFail()->items->first();
        $this->assertSame('Teh Botol', $item->product_name);
        $this->assertSame(5000, $item->unit_price);
    }

    public function test_price_always_comes_from_database(): void
    {
        $product = Product::factory()->create(['selling_price' => 10000]);
        $this->receiveStock($product, 5, 7000);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1, 'subtotal' => 2]],
            'payment_type' => 'tunai',
            'paid_amount' => 20000,
            'total' => 2,
            'discount' => 5000,
        ])->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame(20000, $sale->total);
        $this->assertSame(10000, $sale->items->first()->unit_price);
    }

    public function test_insufficient_stock_rejects_whole_checkout(): void
    {
        $enough = Product::factory()->create();
        $short = Product::factory()->create(['name' => 'Gula Pasir']);
        $this->receiveStock($enough, 10, 1000);
        $this->receiveStock($short, 2, 1000);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [
                ['product_id' => $enough->id, 'quantity' => 3],
                ['product_id' => $short->id, 'quantity' => 3],
            ],
            'payment_type' => 'tunai',
            'paid_amount' => 100000,
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertSame(10, $enough->fresh()->stock);
        $this->assertSame(2, $short->fresh()->stock);
        $this->assertStockMatchesBatches($enough);
    }

    public function test_inactive_product_cannot_be_sold(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);
        $product->update(['is_active' => false]);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_type' => 'tunai',
            'paid_amount' => 100000,
        ])->assertSessionHasErrors('items');

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_cash_payment_must_cover_total(): void
    {
        $product = Product::factory()->create(['selling_price' => 15000]);
        $this->receiveStock($product, 5, 10000);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_type' => 'tunai',
            'paid_amount' => 29999,
        ])->assertSessionHasErrors('paid_amount');

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_type' => 'tunai',
        ])->assertSessionHasErrors('paid_amount');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_empty_cart_and_bad_quantity_are_rejected(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);

        $this->actingAs($this->kasir)->post('/pos', ['items' => [], 'payment_type' => 'tunai', 'paid_amount' => 0])
            ->assertSessionHasErrors('items');
        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 0]],
            'payment_type' => 'tunai',
            'paid_amount' => 1000,
        ])->assertSessionHasErrors('items.0.quantity');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_credit_sale_creates_receivable_with_default_due_date(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['selling_price' => 12000]);
        $this->receiveStock($product, 5, 9000);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_type' => 'kredit',
            'customer_id' => $customer->id,
        ])->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame(0, $sale->paid_amount);
        $this->assertSame(3, $product->fresh()->stock);

        $this->assertDatabaseHas('receivables', [
            'sale_id' => $sale->id,
            'customer_id' => $customer->id,
            'amount' => 24000,
            'paid_amount' => 0,
            'status' => DebtStatus::BelumLunas->value,
        ]);
        $this->assertSame('2026-12-10', $sale->receivable->due_date->toDateString()); // +14 hari
    }

    public function test_credit_sale_due_date_can_be_changed_but_not_in_the_past(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);
        $data = [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_type' => 'kredit',
            'customer_id' => $customer->id,
        ];

        $this->actingAs($this->kasir)->post('/pos', $data + ['due_date' => '2026-11-25'])
            ->assertSessionHasErrors('due_date');

        $this->actingAs($this->kasir)->post('/pos', $data + ['due_date' => '2026-12-31'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-31', Sale::firstOrFail()->receivable->due_date->toDateString());
    }

    public function test_credit_sale_needs_active_registered_customer(): void
    {
        $inactive = Customer::factory()->inactive()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 5, 1000);
        $data = ['items' => [['product_id' => $product->id, 'quantity' => 1]], 'payment_type' => 'kredit'];

        $this->actingAs($this->kasir)->post('/pos', $data)->assertSessionHasErrors('customer_id');
        $this->actingAs($this->kasir)->post('/pos', $data + ['customer_id' => $inactive->id])->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('receivables', 0);
    }

    public function test_same_product_on_two_lines_is_merged(): void
    {
        $product = Product::factory()->create(['selling_price' => 2000]);
        $this->receiveStock($product, 10, 1500);

        $this->actingAs($this->kasir)->post('/pos', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
            'payment_type' => 'tunai',
            'paid_amount' => 10000,
        ])->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame(1, $sale->items()->count());
        $this->assertSame(5, $sale->items->first()->quantity);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_invoice_numbers_continue_per_day(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000]);
        $this->receiveStock($product, 10, 500);
        $data = ['items' => [['product_id' => $product->id, 'quantity' => 1]], 'payment_type' => 'tunai', 'paid_amount' => 1000];

        $this->actingAs($this->kasir)->post('/pos', $data);
        $this->actingAs($this->kasir)->post('/pos', $data);

        $this->assertSame(['INV-20261126-00001', 'INV-20261126-00002'], Sale::orderBy('id')->pluck('number')->all());
    }

    public function test_admin_and_kasir_can_open_pos_and_guest_cannot(): void
    {
        $this->actingAs($this->kasir)->get('/pos')->assertOk()->assertSee('Bayar');
        $this->actingAs(User::factory()->admin()->create())->get('/pos')->assertOk();

        auth()->logout();
        $this->get('/pos')->assertRedirect('/login');
        $this->post('/pos', [])->assertRedirect('/login');
    }
}
