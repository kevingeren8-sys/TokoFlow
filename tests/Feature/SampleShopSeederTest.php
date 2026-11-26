<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Receivable;
use App\Models\Sale;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\ReportService;
use Database\Seeders\SampleShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class SampleShopSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 17:00:00');
    }

    public function test_seeder_needs_an_admin(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('app:create-admin');

        (new SampleShopSeeder)->run();
    }

    public function test_seeder_creates_consistent_sample_data(): void
    {
        User::factory()->admin()->create();

        $this->seed(SampleShopSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(20, Product::count());
        $this->assertTrue(User::where('username', 'kasir_demo')->exists());
        $this->assertGreaterThan(50, Sale::count());
        $this->assertSame(1, Sale::where('status', SaleStatus::Dibatalkan)->count());

        // Stok selalu sama dengan jumlah sisa batch FIFO.
        foreach (Product::all() as $product) {
            $this->assertSame(
                (int) StockBatch::where('product_id', $product->id)->sum('remaining'),
                $product->stock,
                "Stok {$product->name} tidak sama dengan sisa batch."
            );
        }

        // Ada bahan untuk laporan dan pengingat.
        $summary = app(ReportService::class)->summary(today()->subDays(29), today());
        $this->assertGreaterThan(0, $summary['omzet']);
        $this->assertGreaterThan(0, $summary['profit']);
        $this->assertGreaterThan(0, $summary['stock_out_loss']);
        $this->assertTrue(Payable::overdue()->exists());
        $this->assertTrue(Payable::dueSoon()->exists());
        $this->assertTrue(Receivable::needsReminder()->exists());
        $this->assertTrue(Product::lowStock()->exists());

        // Tidak ada transaksi di masa depan.
        $this->assertFalse(Sale::where('created_at', '>', now())->exists());
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        User::factory()->admin()->create();

        $this->seed(SampleShopSeeder::class);
        $counts = [Category::count(), Product::count(), Supplier::count(), Customer::count(), User::count(), Purchase::count(), Sale::count()];
        $kasirPassword = User::where('username', 'kasir_demo')->value('password');

        $this->seed(SampleShopSeeder::class);

        $this->assertSame($counts, [Category::count(), Product::count(), Supplier::count(), Customer::count(), User::count(), Purchase::count(), Sale::count()]);
        $this->assertSame($kasirPassword, User::where('username', 'kasir_demo')->value('password'));
    }

    public function test_seeder_does_not_mix_sample_transactions_into_real_data(): void
    {
        $admin = User::factory()->admin()->create();

        // Toko sudah punya transaksi asli.
        app(PurchaseService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'purchase_date' => '2026-11-20',
            'payment_type' => 'lunas',
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 5, 'unit_cost' => 1000]],
        ], $admin);

        $this->seed(SampleShopSeeder::class);

        $this->assertSame(1, Purchase::count());
        $this->assertSame(0, Sale::count());
    }
}
