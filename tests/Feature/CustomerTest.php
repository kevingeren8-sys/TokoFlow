<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_customer(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/customers')->assertOk();
        $this->actingAs($admin)->get('/customers/create')->assertOk();

        $this->actingAs($admin)->post('/customers', [
            'name' => 'Bu Sari',
            'phone' => '081298765432',
            'is_active' => '1',
        ])->assertRedirect('/customers');

        $customer = Customer::where('name', 'Bu Sari')->firstOrFail();

        $this->actingAs($admin)->get("/customers/{$customer->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/customers/{$customer->id}", ['name' => 'Bu Sari Warung'])
            ->assertRedirect('/customers');

        $customer->refresh();
        $this->assertSame('Bu Sari Warung', $customer->name);
        $this->assertFalse($customer->is_active);
    }

    public function test_kasir_cannot_manage_customers(): void
    {
        $kasir = User::factory()->create();
        $customer = Customer::factory()->create(['name' => 'Asli']);

        $this->actingAs($kasir)->get('/customers')->assertForbidden();
        $this->actingAs($kasir)->get('/customers/create')->assertForbidden();
        $this->actingAs($kasir)->post('/customers', ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($kasir)->get("/customers/{$customer->id}/edit")->assertForbidden();
        $this->actingAs($kasir)->put("/customers/{$customer->id}", ['name' => 'Ganti'])->assertForbidden();

        $this->assertSame('Asli', $customer->fresh()->name);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_kasir_can_look_up_active_customers_for_credit_sales(): void
    {
        $kasir = User::factory()->create();
        Customer::factory()->create(['name' => 'Pak Joko']);
        Customer::factory()->inactive()->create(['name' => 'Pak Lama']);

        $this->actingAs($kasir)->getJson('/lookup/customers?q=pak')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Pak Joko');
    }
}
