<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDebts;
use Tests\TestCase;

class DebtListTest extends TestCase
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

    public function test_overdue_and_due_soon_are_marked(): void
    {
        $this->createPayable(100000, '2026-11-20', supplierName: 'Supplier Telat');   // lewat 6 hari
        $this->createPayable(100000, '2026-11-26', supplierName: 'Supplier Hari Ini'); // hari ini
        $this->createPayable(100000, '2026-11-29', supplierName: 'Supplier H3');       // 3 hari lagi
        $this->createPayable(100000, '2026-12-20', supplierName: 'Supplier Aman');

        $this->actingAs($this->admin)->get('/payables')
            ->assertSee('Lewat 6 hari')
            ->assertSee('Hari ini')
            ->assertSee('3 hari lagi');

        // Dicek dari isi tabel, karena lonceng di navbar juga menampilkan nama supplier.
        $this->assertSame(['Supplier Telat'], $this->supplierNamesIn('/payables?due=overdue'));
        $this->assertSame(['Supplier Hari Ini', 'Supplier H3'], $this->supplierNamesIn('/payables?due=soon'));
    }

    private function supplierNamesIn(string $url): array
    {
        return $this->actingAs($this->admin)->get($url)
            ->viewData('payables')
            ->pluck('supplier.name')
            ->all();
    }

    public function test_status_filter_hides_paid_debts_by_default(): void
    {
        $paid = $this->createPayable(100000, '2026-12-01', supplierName: 'Supplier Lunas');
        $this->createPayable(100000, '2026-12-01', supplierName: 'Supplier Belum');
        $this->actingAs($this->admin)->post("/payables/{$paid->id}/payments", ['amount' => 100000, 'payment_date' => '2026-11-26']);

        $this->assertSame(['Supplier Belum'], $this->supplierNamesIn('/payables'));
        $this->assertSame(['Supplier Lunas'], $this->supplierNamesIn('/payables?status=lunas'));
        $this->assertEqualsCanonicalizing(['Supplier Lunas', 'Supplier Belum'], $this->supplierNamesIn('/payables?status=semua'));
    }

    public function test_summary_shows_remaining_and_overdue_totals(): void
    {
        $partlyPaid = $this->createPayable(300000, '2026-11-20');
        $this->createPayable(200000, '2026-12-20');
        $this->actingAs($this->admin)->post("/payables/{$partlyPaid->id}/payments", ['amount' => 100000, 'payment_date' => '2026-11-26']);

        $response = $this->actingAs($this->admin)->get('/payables');

        $summary = $response->viewData('summary');
        $this->assertSame(400000, $summary['remaining']);
        $this->assertSame(2, $summary['unpaid_count']);
        $this->assertSame(200000, $summary['overdue_remaining']);
        $this->assertSame(1, $summary['overdue_count']);
    }

    public function test_receivables_can_be_searched_by_customer(): void
    {
        $this->createReceivable(50000, customerName: 'Bu Sari');
        $this->createReceivable(60000, customerName: 'Pak Joko');

        $this->actingAs($this->admin)->get('/receivables?search=joko')
            ->assertSee('Pak Joko')
            ->assertDontSee('Bu Sari');
    }
}
