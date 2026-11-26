<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDebts;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesDebts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');
    }

    private function sell(User $cashier, Product $product, int $quantity): void
    {
        app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            'payment_type' => 'tunai',
            'paid_amount' => 10000000,
        ], $cashier);
    }

    public function test_admin_sees_today_and_month_figures(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 10000]);
        $this->receiveStock($product, 20, 7000);

        Carbon::setTestNow('2026-11-05 10:00:00');
        $this->sell(User::factory()->create(), $product, 3); // awal bulan
        Carbon::setTestNow('2026-11-26 10:00:00');
        $this->sell(User::factory()->create(), $product, 2); // hari ini

        $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

        $this->assertSame(1, $response->viewData('today')['sales_count']);
        $this->assertSame(20000, $response->viewData('today')['omzet']);
        $this->assertSame(6000, $response->viewData('today')['profit']);
        $this->assertSame(2, $response->viewData('month')['sales_count']);
        $this->assertSame(50000, $response->viewData('month')['omzet']);
        $this->assertCount(30, $response->viewData('daily'));

        $response->assertSee('Laba kotor hari ini')->assertSee('Rp 20.000');
    }

    public function test_voided_sales_are_not_counted(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 10000]);
        $this->receiveStock($product, 20, 7000);

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_type' => 'tunai',
            'paid_amount' => 20000,
        ], User::factory()->create());
        app(SaleService::class)->void($sale, 'Salah input', $admin);

        $response = $this->actingAs($admin)->get('/dashboard');

        $this->assertSame(0, $response->viewData('today')['sales_count']);
        $this->assertSame(0, $response->viewData('today')['omzet']);
    }

    public function test_admin_sees_reminders_and_low_stock(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->create(['name' => 'Minyak Goreng', 'min_stock' => 5]);
        $this->createPayable(100000, '2026-11-20', supplierName: 'Supplier Telat');

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('Supplier Telat')
            ->assertSee('Lewat 6 hari')
            ->assertSee('Minyak Goreng');
    }

    public function test_kasir_only_sees_own_sales_without_profit(): void
    {
        $andi = User::factory()->create();
        $budi = User::factory()->create();
        $product = Product::factory()->create(['selling_price' => 10000]);
        $this->receiveStock($product, 20, 7000);

        $this->sell($andi, $product, 1);
        $this->sell($budi, $product, 5);

        $response = $this->actingAs($andi)->get('/dashboard')->assertOk();

        $this->assertSame(['sales_count' => 1, 'omzet' => 10000], $response->viewData('today'));
        $response->assertSee('Buka Kasir')
            ->assertSee('Rp 10.000')
            ->assertDontSee('Rp 50.000')
            ->assertDontSee('Laba kotor')
            ->assertDontSee('HPP');
    }
}
