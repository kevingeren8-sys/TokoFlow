<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    public function test_admin_sees_all_movements_with_their_source(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['name' => 'Gula Pasir']);
        $this->receiveStock($product, 10, 15000);
        $this->actingAs($admin)->post('/stock-outs', [
            'product_id' => $product->id, 'quantity' => 2, 'reason' => 'rusak', 'out_date' => today()->toDateString(),
        ]);

        $this->actingAs($admin)->get('/stock-movements')
            ->assertOk()
            ->assertSee('Gula Pasir')
            ->assertSee('Barang masuk')
            ->assertSee('Barang keluar')
            ->assertSee('BM-')
            ->assertSee('BK-')
            ->assertSee('-2');
    }

    public function test_sale_and_void_movements_link_to_the_sale(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 1000);

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'payment_type' => 'tunai',
            'paid_amount' => 100000,
        ], User::factory()->create());
        app(SaleService::class)->void($sale, 'Salah input', $admin);

        $saleLink = 'href="'.route('sales.show', $sale).'"';

        $this->actingAs($admin)->get('/stock-movements?type=sale')->assertSee($saleLink, false)->assertSee($sale->number);
        $this->actingAs($admin)->get('/stock-movements?type=sale_void')->assertSee($saleLink, false);
        $this->actingAs($admin)->get("/products/{$product->id}")->assertSee($saleLink, false);
    }

    public function test_movements_can_be_filtered_by_product_and_type(): void
    {
        $admin = User::factory()->admin()->create();
        $sugar = Product::factory()->create(['name' => 'Gula Pasir']);
        $rice = Product::factory()->create(['name' => 'Beras Pandan']);
        $this->receiveStock($sugar, 10, 15000);
        $this->receiveStock($rice, 10, 14000);

        $this->actingAs($admin)->get('/stock-movements?search=gula')
            ->assertSee('Gula Pasir')
            ->assertDontSee('Beras Pandan');

        $this->actingAs($admin)->get('/stock-movements?type=stock_out')
            ->assertDontSee('Gula Pasir')
            ->assertSee('Belum ada perubahan stok');
    }

    public function test_product_page_shows_recent_movements_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 7, 1000);

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertSee('Perubahan Stok Terakhir')
            ->assertSee('+7');
    }

    public function test_kasir_cannot_see_stock_movements(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($kasir)->get('/stock-movements')->assertForbidden();
        $this->actingAs($kasir)->get("/products/{$product->id}")->assertOk()->assertDontSee('Perubahan Stok Terakhir');
    }
}
