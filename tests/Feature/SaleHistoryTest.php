<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class SaleHistoryTest extends TestCase
{
    use CreatesStock;
    use RefreshDatabase;

    private function sell(User $cashier, Product $product, int $quantity = 1): Sale
    {
        return app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            'payment_type' => 'tunai',
            'paid_amount' => 1000000,
        ], $cashier);
    }

    public function test_kasir_only_sees_own_sales(): void
    {
        $andi = User::factory()->create(['name' => 'Andi']);
        $budi = User::factory()->create(['name' => 'Budi']);
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 1000);

        $andiSale = $this->sell($andi, $product);
        $budiSale = $this->sell($budi, $product);

        $this->actingAs($andi)->get('/sales')
            ->assertOk()
            ->assertSee($andiSale->number)
            ->assertDontSee($budiSale->number);

        // Kasir tidak bisa melihat penjualan kasir lain lewat filter atau URL langsung.
        $this->actingAs($andi)->get("/sales?user_id={$budi->id}")->assertDontSee($budiSale->number);
        $this->actingAs($andi)->get("/sales/{$andiSale->id}")->assertOk();
        $this->actingAs($andi)->get("/sales/{$andiSale->id}/receipt")->assertOk();
        $this->actingAs($andi)->get("/sales/{$budiSale->id}")->assertForbidden();
        $this->actingAs($andi)->get("/sales/{$budiSale->id}/receipt")->assertForbidden();
    }

    public function test_admin_sees_all_sales_and_can_filter_by_cashier(): void
    {
        $admin = User::factory()->admin()->create();
        $andi = User::factory()->create();
        $budi = User::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 1000);

        $andiSale = $this->sell($andi, $product);
        $budiSale = $this->sell($budi, $product);

        $this->actingAs($admin)->get('/sales')->assertSee($andiSale->number)->assertSee($budiSale->number);
        $this->actingAs($admin)->get("/sales?user_id={$andi->id}")->assertSee($andiSale->number)->assertDontSee($budiSale->number);
        $this->actingAs($admin)->get("/sales/{$budiSale->id}")->assertOk()->assertSee('HPP (modal)');
    }

    public function test_receipt_shows_items_and_change(): void
    {
        $kasir = User::factory()->create(['name' => 'Siti']);
        $product = Product::factory()->create(['name' => 'Aqua 600ml', 'selling_price' => 4000]);
        $this->receiveStock($product, 10, 3000);

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'payment_type' => 'tunai',
            'paid_amount' => 20000,
        ], $kasir);

        $this->actingAs($kasir)->get("/sales/{$sale->id}/receipt")
            ->assertOk()
            ->assertSee($sale->number)
            ->assertSee('Aqua 600ml')
            ->assertSee('3 x 4.000')
            ->assertSee('12.000')
            ->assertSee('8.000')
            ->assertSee('Kasir: Siti');
    }

    public function test_kasir_does_not_see_cost_or_void_form(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 1000);
        $sale = $this->sell($kasir, $product);

        $this->actingAs($kasir)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertDontSee('HPP (modal)')
            ->assertDontSee('Batalkan penjualan');
    }
}
