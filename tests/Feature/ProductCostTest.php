<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class ProductCostTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    public function test_product_page_shows_fifo_cost_and_margin_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 4000]);

        $this->receiveStock($product, 10, 3000, '2026-11-01');
        $this->receiveStock($product, 10, 3500, '2026-11-10');

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertOk()
            ->assertSee('Harga modal (FIFO)')
            ->assertSee('Rp 3.000')
            ->assertSee('Rp 1.000')
            ->assertSee('Batch Stok (FIFO)')
            ->assertDontSee('lebih rendah dari modal');
    }

    public function test_older_purchase_date_is_used_first_even_if_entered_later(): void
    {
        $product = Product::factory()->create();

        $this->receiveStock($product, 10, 3500, '2026-11-10');
        $this->receiveStock($product, 10, 3000, '2026-11-01');

        $this->assertSame(3000, $product->currentCost());
    }

    public function test_admin_is_warned_when_selling_price_is_below_cost(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 2500]);

        $this->receiveStock($product, 10, 3000, '2026-11-01');

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertSee('lebih rendah dari modal');
    }

    public function test_last_cost_is_shown_when_stock_is_empty(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 4000]);
        $this->receiveStock($product, 10, 3000, '2026-11-01');

        // Tahap 3 belum punya penjualan, jadi stok dihabiskan langsung untuk menguji tampilan.
        PurchaseItem::first()->batch->update(['remaining' => 0]);
        $product->forceFill(['stock' => 0])->save();

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertSee('Modal terakhir (stok habis)');
    }

    public function test_kasir_does_not_see_cost(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create(['selling_price' => 4000]);
        $this->receiveStock($product, 10, 3000, '2026-11-01');

        $this->actingAs($kasir)->get("/products/{$product->id}")
            ->assertOk()
            ->assertDontSee('Harga modal')
            ->assertDontSee('Rp 3.000')
            ->assertDontSee('Batch Stok');
    }
}
