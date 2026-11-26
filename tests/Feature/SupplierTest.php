<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_supplier(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/suppliers')->assertOk();
        $this->actingAs($admin)->get('/suppliers/create')->assertOk();

        $this->actingAs($admin)->post('/suppliers', [
            'name' => 'CV Sumber Rejeki',
            'phone' => '081234567890',
            'is_active' => '1',
        ])->assertRedirect('/suppliers');

        $supplier = Supplier::where('name', 'CV Sumber Rejeki')->firstOrFail();
        $this->assertTrue($supplier->is_active);

        $this->actingAs($admin)->get("/suppliers/{$supplier->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/suppliers/{$supplier->id}", [
            'name' => 'CV Sumber Rejeki Baru',
            'phone' => '0811',
        ])->assertRedirect('/suppliers');

        $supplier->refresh();
        $this->assertSame('CV Sumber Rejeki Baru', $supplier->name);
        $this->assertFalse($supplier->is_active);
    }

    public function test_supplier_name_is_required(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/suppliers', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_admin_can_search_suppliers(): void
    {
        $admin = User::factory()->admin()->create();
        Supplier::factory()->create(['name' => 'Toko Grosir Jaya']);
        Supplier::factory()->create(['name' => 'Agen Minuman Segar']);

        $this->actingAs($admin)->get('/suppliers?search=grosir')
            ->assertSee('Toko Grosir Jaya')
            ->assertDontSee('Agen Minuman Segar');
    }

    public function test_kasir_cannot_manage_suppliers(): void
    {
        $kasir = User::factory()->create();
        $supplier = Supplier::factory()->create(['name' => 'Asli']);

        $this->actingAs($kasir)->get('/suppliers')->assertForbidden();
        $this->actingAs($kasir)->get('/suppliers/create')->assertForbidden();
        $this->actingAs($kasir)->post('/suppliers', ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($kasir)->get("/suppliers/{$supplier->id}/edit")->assertForbidden();
        $this->actingAs($kasir)->put("/suppliers/{$supplier->id}", ['name' => 'Ganti'])->assertForbidden();

        $this->assertSame('Asli', $supplier->fresh()->name);
        $this->assertDatabaseCount('suppliers', 1);
    }
}
