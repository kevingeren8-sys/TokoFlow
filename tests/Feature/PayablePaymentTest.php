<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDebts;
use Tests\TestCase;

class PayablePaymentTest extends TestCase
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
        $payable = $this->createPayable(500000, '2026-12-01');

        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", [
            'amount' => 200000,
            'payment_date' => '2026-11-20',
            'note' => 'Transfer BCA',
        ])->assertRedirect("/payables/{$payable->id}")->assertSessionHasNoErrors();

        $payable->refresh();
        $this->assertSame(200000, $payable->paid_amount);
        $this->assertSame(300000, $payable->remaining());
        $this->assertSame(DebtStatus::BelumLunas, $payable->status);
        $this->assertDatabaseHas('payable_payments', [
            'payable_id' => $payable->id,
            'amount' => 200000,
            'note' => 'Transfer BCA',
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", [
            'amount' => 300000,
            'payment_date' => '2026-11-26',
        ])->assertSessionHas('success', 'Pembayaran berhasil dicatat. Utang sudah lunas.');

        $payable->refresh();
        $this->assertSame(500000, $payable->paid_amount);
        $this->assertSame(DebtStatus::Lunas, $payable->status);
        $this->assertSame(2, $payable->payments()->count());
    }

    public function test_payment_cannot_exceed_remaining(): void
    {
        $payable = $this->createPayable(100000, '2026-12-01');
        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", ['amount' => 60000, 'payment_date' => '2026-11-26']);

        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", ['amount' => 40001, 'payment_date' => '2026-11-26'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(60000, $payable->fresh()->paid_amount);
        $this->assertSame(1, $payable->payments()->count());
    }

    public function test_amount_and_date_are_validated(): void
    {
        $payable = $this->createPayable(100000, '2026-12-01', '2026-11-10');
        $url = "/payables/{$payable->id}/payments";

        $this->actingAs($this->admin)->post($url, ['amount' => 0, 'payment_date' => '2026-11-26'])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post($url, ['amount' => -5, 'payment_date' => '2026-11-26'])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post($url, ['amount' => '100.5', 'payment_date' => '2026-11-26'])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post($url, ['amount' => 1000, 'payment_date' => '2026-11-27'])->assertSessionHasErrors('payment_date');
        $this->actingAs($this->admin)->post($url, ['amount' => 1000, 'payment_date' => '2026-11-09'])->assertSessionHasErrors('payment_date');

        $this->assertSame(0, $payable->fresh()->paid_amount);
        $this->assertDatabaseCount('payable_payments', 0);
    }

    public function test_paid_off_payable_cannot_be_paid_again(): void
    {
        $payable = $this->createPayable(100000, '2026-12-01');
        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", ['amount' => 100000, 'payment_date' => '2026-11-26']);

        $this->actingAs($this->admin)->post("/payables/{$payable->id}/payments", ['amount' => 1, 'payment_date' => '2026-11-26'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, $payable->payments()->count());
    }

    public function test_admin_can_view_payable_pages(): void
    {
        $payable = $this->createPayable(250000, '2026-12-01', supplierName: 'Agen Sembako Jaya');

        $this->actingAs($this->admin)->get('/payables')->assertOk()->assertSee('Agen Sembako Jaya')->assertSee('Rp 250.000');
        $this->actingAs($this->admin)->get("/payables/{$payable->id}")->assertOk()->assertSee('Catat Pembayaran');
    }

    public function test_kasir_cannot_access_payables(): void
    {
        $kasir = User::factory()->create();
        $payable = $this->createPayable(100000, '2026-12-01');

        $this->actingAs($kasir)->get('/payables')->assertForbidden();
        $this->actingAs($kasir)->get("/payables/{$payable->id}")->assertForbidden();
        $this->actingAs($kasir)->post("/payables/{$payable->id}/payments", ['amount' => 1000, 'payment_date' => '2026-11-26'])
            ->assertForbidden();

        $this->assertSame(0, $payable->fresh()->paid_amount);
    }
}
