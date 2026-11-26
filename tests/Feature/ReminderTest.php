<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDebts;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use CreatesDebts;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_bell_counts_low_stock_and_due_debts(): void
    {
        Product::factory()->create(['name' => 'Gula Pasir', 'min_stock' => 5]); // stok 0, jadi menipis
        Product::factory()->inactive()->create(['min_stock' => 5]);             // nonaktif, tidak dihitung
        $this->createPayable(100000, '2026-11-28', supplierName: 'Supplier Segera');
        $this->createPayable(100000, '2026-12-20', supplierName: 'Supplier Aman');
        $this->createReceivable(50000, '2026-11-27', customerName: 'Bu Sari');

        // Produk dari createPayable/createReceivable juga stok menipis (min_stock 5 dari factory).
        $lowStock = Product::where('is_active', true)->lowStock()->count();

        $bell = app(ReminderService::class)->bellFor($this->admin);
        $this->assertSame($lowStock, $bell['low_stock_count']);
        $this->assertSame(1, $bell['payables_count']);
        $this->assertSame(1, $bell['receivables_count']);
        $this->assertSame($lowStock + 2, $bell['total']);

        // Lonceng tampil di navbar pada setiap halaman.
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertSee('Pengingat ('.($lowStock + 2).')')
            ->assertSee('Supplier Segera')
            ->assertSee('Bu Sari')
            ->assertDontSee('Supplier Aman');
    }

    public function test_kasir_bell_only_shows_low_stock(): void
    {
        $kasir = User::factory()->create();
        Product::factory()->create(['min_stock' => 5]);
        $this->createPayable(100000, '2026-11-20', supplierName: 'Supplier Telat');

        $bell = app(ReminderService::class)->bellFor($kasir);

        $this->assertSame(0, $bell['payables_count']);
        $this->assertSame(0, $bell['receivables_count']);
        $this->assertSame($bell['low_stock_count'], $bell['total']);
        $this->actingAs($kasir)->get('/dashboard')->assertDontSee('Supplier Telat')->assertDontSee('Lihat semua pengingat');
    }

    public function test_paid_and_cancelled_debts_are_not_reminded(): void
    {
        $paid = $this->createPayable(100000, '2026-11-20', supplierName: 'Supplier Lunas');
        $this->actingAs($this->admin)->post("/payables/{$paid->id}/payments", ['amount' => 100000, 'payment_date' => '2026-11-26']);

        $cancelled = $this->createReceivable(50000, '2026-11-27', customerName: 'Pelanggan Batal');
        $this->actingAs($this->admin)->post("/sales/{$cancelled->sale_id}/void", ['reason' => 'Batal']);

        $this->actingAs($this->admin)->get('/reminders')
            ->assertOk()
            ->assertDontSee('Supplier Lunas')
            ->assertDontSee('Pelanggan Batal')
            ->assertSee('Tidak ada utang yang perlu diingatkan')
            ->assertSee('Tidak ada piutang yang perlu diingatkan');
    }

    public function test_reminders_page_lists_everything_that_needs_attention(): void
    {
        $product = Product::factory()->create(['name' => 'Minyak Goreng', 'min_stock' => 10]);
        $this->receiveStock($product, 4, 15000);
        $this->createPayable(100000, '2026-11-20', supplierName: 'Supplier Telat');
        $this->createReceivable(50000, '2026-11-26', customerName: 'Bu Sari');

        $this->actingAs($this->admin)->get('/reminders')
            ->assertOk()
            ->assertSee('Supplier Telat')
            ->assertSee('Lewat 6 hari')
            ->assertSee('Bu Sari')
            ->assertSee('Hari ini')
            ->assertSee('Minyak Goreng');
    }

    public function test_kasir_cannot_open_reminders_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/reminders')->assertForbidden();
    }
}
