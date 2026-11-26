<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockOutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesStock;
use Tests\TestCase;

class ReportTest extends TestCase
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

    /**
     * Jual pada tanggal tertentu (jam 10 pagi).
     */
    private function sellOn(string $date, Product $product, int $quantity): Sale
    {
        Carbon::setTestNow($date.' 10:00:00');

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            'payment_type' => 'tunai',
            'paid_amount' => 10000000,
        ], User::factory()->create());

        Carbon::setTestNow('2026-11-26 10:00:00');

        return $sale;
    }

    public function test_summary_uses_fifo_cost_and_skips_voided_sales(): void
    {
        $product = Product::factory()->create(['selling_price' => 5000]);
        $this->receiveStock($product, 10, 3000, '2026-11-01');
        $this->receiveStock($product, 10, 3500, '2026-11-02');

        $this->sellOn('2026-11-20', $product, 12); // HPP: 10 x 3.000 + 2 x 3.500 = 37.000
        $voided = $this->sellOn('2026-11-21', $product, 2);
        app(SaleService::class)->void($voided, 'Salah input', $this->admin);

        $summary = app(ReportService::class)->summary(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertSame(1, $summary['sales_count']);
        $this->assertSame(60000, $summary['omzet']);
        $this->assertSame(37000, $summary['hpp']);
        $this->assertSame(23000, $summary['profit']);
        $this->assertSame(38.3, $summary['margin']);
    }

    public function test_date_range_includes_both_ends(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000]);
        $this->receiveStock($product, 20, 500);

        $this->sellOn('2026-11-09', $product, 1);
        $this->sellOn('2026-11-10', $product, 2);
        $this->sellOn('2026-11-15', $product, 3);
        $this->sellOn('2026-11-16', $product, 4);

        $summary = app(ReportService::class)->summary(Carbon::parse('2026-11-10'), Carbon::parse('2026-11-15'));

        $this->assertSame(2, $summary['sales_count']);
        $this->assertSame(5000, $summary['omzet']);
    }

    public function test_daily_totals_include_days_without_sales(): void
    {
        $product = Product::factory()->create(['selling_price' => 2000]);
        $this->receiveStock($product, 20, 1000);
        $this->sellOn('2026-11-10', $product, 1);
        $this->sellOn('2026-11-10', $product, 2);
        $this->sellOn('2026-11-12', $product, 1);

        $daily = app(ReportService::class)->dailyTotals(Carbon::parse('2026-11-10'), Carbon::parse('2026-11-12'));

        $this->assertCount(3, $daily);
        $this->assertSame(['2026-11-10', 2, 6000, 3000], [$daily[0]['date']->toDateString(), $daily[0]['sales_count'], $daily[0]['omzet'], $daily[0]['profit']]);
        $this->assertSame(['2026-11-11', 0, 0, 0], [$daily[1]['date']->toDateString(), $daily[1]['sales_count'], $daily[1]['omzet'], $daily[1]['profit']]);
        $this->assertSame(['2026-11-12', 1, 2000, 1000], [$daily[2]['date']->toDateString(), $daily[2]['sales_count'], $daily[2]['omzet'], $daily[2]['profit']]);
    }

    public function test_best_sellers_are_ordered_by_quantity(): void
    {
        $indomie = Product::factory()->create(['name' => 'Indomie Goreng', 'selling_price' => 3500]);
        $aqua = Product::factory()->create(['name' => 'Aqua 600ml', 'selling_price' => 4000]);
        $this->receiveStock($indomie, 50, 2800);
        $this->receiveStock($aqua, 50, 3000);

        $this->sellOn('2026-11-20', $aqua, 3);
        $this->sellOn('2026-11-21', $indomie, 10);
        $this->sellOn('2026-11-22', $aqua, 2);

        $best = app(ReportService::class)->bestSellers(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertSame(['Indomie Goreng', 'Aqua 600ml'], $best->pluck('name')->all());
        $this->assertSame(10, $best[0]['quantity']);
        $this->assertSame(35000, $best[0]['omzet']);
        $this->assertSame(7000, $best[0]['profit']);
        $this->assertSame(5, $best[1]['quantity']);
    }

    public function test_stock_out_loss_is_reported_by_reason(): void
    {
        $product = Product::factory()->create();
        $this->receiveStock($product, 10, 2000);

        app(StockOutService::class)->create(
            ['product_id' => $product->id, 'quantity' => 2, 'reason' => 'rusak', 'out_date' => '2026-11-20'],
            $this->admin,
        );
        app(StockOutService::class)->create(
            ['product_id' => $product->id, 'quantity' => 1, 'reason' => 'kedaluwarsa', 'out_date' => '2026-10-31'], // di luar rentang
            $this->admin,
        );

        $reports = app(ReportService::class);
        $from = Carbon::parse('2026-11-01');
        $to = Carbon::parse('2026-11-30');

        $this->assertSame(4000, $reports->summary($from, $to)['stock_out_loss']);

        $byReason = collect($reports->stockOutLossByReason($from, $to))->keyBy(fn ($row) => $row['reason']->value);
        $this->assertSame(4000, $byReason['rusak']['loss']);
        $this->assertSame(0, $byReason['kedaluwarsa']['loss']);
    }

    public function test_report_page_shows_figures_for_admin(): void
    {
        $product = Product::factory()->create(['name' => 'Gula Pasir', 'selling_price' => 18000]);
        $this->receiveStock($product, 10, 15000);
        $this->sellOn('2026-11-20', $product, 2);

        $this->actingAs($this->admin)->get('/reports?from=2026-11-01&to=2026-11-30')
            ->assertOk()
            ->assertSee('Rp 36.000')   // omzet
            ->assertSee('Rp 30.000')   // HPP
            ->assertSee('Rp 6.000')    // laba kotor
            ->assertSee('Gula Pasir')
            ->assertSee('20/11/2026');
    }

    public function test_report_defaults_to_this_month(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports')->assertOk();

        $this->assertSame('2026-11-01', $response->viewData('from')->toDateString());
        $this->assertSame('2026-11-26', $response->viewData('to')->toDateString());
    }

    public function test_invalid_ranges_are_rejected(): void
    {
        $this->actingAs($this->admin)->get('/reports?from=2026-11-20&to=2026-11-10')->assertSessionHasErrors('to');
        $this->actingAs($this->admin)->get('/reports?from=2025-01-01&to=2026-11-26')->assertSessionHasErrors('to');
    }

    public function test_kasir_cannot_open_reports(): void
    {
        $this->actingAs(User::factory()->create())->get('/reports')->assertForbidden();
    }
}
