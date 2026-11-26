<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\SaleStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDebts;
use Tests\TestCase;

class ReceivablePaymentTest extends TestCase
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

    public function test_partial_payments_until_paid_off(): void
    {
        $receivable = $this->createReceivable(90000);

        $this->actingAs($this->admin)->post("/receivables/{$receivable->id}/payments", [
            'amount' => 40000,
            'payment_date' => '2026-11-26',
        ])->assertRedirect("/receivables/{$receivable->id}");

        $receivable->refresh();
        $this->assertSame(50000, $receivable->remaining());
        $this->assertSame(DebtStatus::BelumLunas, $receivable->status);

        $this->actingAs($this->admin)->post("/receivables/{$receivable->id}/payments", [
            'amount' => 50000,
            'payment_date' => '2026-11-26',
        ]);

        $this->assertSame(DebtStatus::Lunas, $receivable->fresh()->status);
        $this->assertDatabaseCount('receivable_payments', 2);
    }

    public function test_payment_cannot_exceed_remaining_or_be_before_sale(): void
    {
        $receivable = $this->createReceivable(90000);
        $url = "/receivables/{$receivable->id}/payments";

        $this->actingAs($this->admin)->post($url, ['amount' => 90001, 'payment_date' => '2026-11-26'])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post($url, ['amount' => 1000, 'payment_date' => '2026-11-25'])->assertSessionHasErrors('payment_date');

        $this->assertSame(0, $receivable->fresh()->paid_amount);
    }

    public function test_cancelled_receivable_cannot_be_paid(): void
    {
        $receivable = $this->createReceivable(90000);
        $this->actingAs($this->admin)->post("/sales/{$receivable->sale_id}/void", ['reason' => 'Batal']);
        $this->assertSame(DebtStatus::Dibatalkan, $receivable->fresh()->status);

        $this->actingAs($this->admin)->post("/receivables/{$receivable->id}/payments", ['amount' => 1000, 'payment_date' => '2026-11-26'])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('receivable_payments', 0);
    }

    public function test_sale_cannot_be_voided_after_partial_payment(): void
    {
        $receivable = $this->createReceivable(90000);
        $this->actingAs($this->admin)->post("/receivables/{$receivable->id}/payments", ['amount' => 10000, 'payment_date' => '2026-11-26']);

        $this->actingAs($this->admin)->post("/sales/{$receivable->sale_id}/void", ['reason' => 'Batal'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(SaleStatus::Selesai, $receivable->sale->fresh()->status);
        $this->assertSame(DebtStatus::BelumLunas, $receivable->fresh()->status);
    }

    public function test_admin_can_view_receivable_pages(): void
    {
        $receivable = $this->createReceivable(75000, customerName: 'Pak Joko');

        $this->actingAs($this->admin)->get('/receivables')->assertOk()->assertSee('Pak Joko')->assertSee('Rp 75.000');
        $this->actingAs($this->admin)->get("/receivables/{$receivable->id}")->assertOk()->assertSee('Catat Pembayaran');
    }

    public function test_kasir_cannot_access_receivables(): void
    {
        $kasir = User::factory()->create();
        $receivable = $this->createReceivable(90000);

        $this->actingAs($kasir)->get('/receivables')->assertForbidden();
        $this->actingAs($kasir)->get("/receivables/{$receivable->id}")->assertForbidden();
        $this->actingAs($kasir)->post("/receivables/{$receivable->id}/payments", ['amount' => 1000, 'payment_date' => '2026-11-26'])
            ->assertForbidden();

        $this->assertSame(0, $receivable->fresh()->paid_amount);
    }
}
