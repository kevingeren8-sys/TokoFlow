<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_lookup_by_name_skips_inactive_products(): void
    {
        $kasir = User::factory()->create();
        Product::factory()->create(['name' => 'Indomie Goreng']);
        Product::factory()->create(['name' => 'Indomie Soto']);
        Product::factory()->inactive()->create(['name' => 'Indomie Lama']);

        $this->actingAs($kasir)->getJson('/lookup/products?q=indomie')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['name' => 'Indomie Lama']);
    }

    public function test_exact_barcode_returns_only_that_product(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->create(['code' => '089686010947', 'name' => 'Indomie Goreng']);
        Product::factory()->create(['code' => '0896860109470', 'name' => 'Produk Mirip']);

        $this->actingAs($admin)->getJson('/lookup/products?q=089686010947')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Indomie Goreng');
    }

    public function test_product_lookup_hides_cost_from_kasir(): void
    {
        $kasir = User::factory()->create();
        Product::factory()->create(['name' => 'Kopi Sachet']);

        $this->actingAs($kasir)->getJson('/lookup/products?q=kopi')
            ->assertJsonPath('0.last_cost', null);
    }

    public function test_admin_can_include_inactive_products_but_kasir_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->create();
        Product::factory()->inactive()->create(['name' => 'Roti Lama']);

        $this->actingAs($admin)->getJson('/lookup/products?q=roti&include_inactive=1')
            ->assertJsonCount(1)
            ->assertJsonPath('0.is_active', false);

        $this->actingAs($kasir)->getJson('/lookup/products?q=roti&include_inactive=1')
            ->assertJsonCount(0);
    }

    public function test_supplier_lookup_is_admin_only(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->create();
        Supplier::factory()->create(['name' => 'Agen Sembako']);
        Supplier::factory()->inactive()->create(['name' => 'Agen Lama']);

        $this->actingAs($admin)->getJson('/lookup/suppliers?q=agen')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Agen Sembako');

        $this->actingAs($kasir)->getJson('/lookup/suppliers?q=agen')->assertForbidden();
    }

    public function test_guest_cannot_use_lookup(): void
    {
        $this->getJson('/lookup/products?q=a')->assertUnauthorized();
    }
}
