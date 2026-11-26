<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_menu_groups(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/menu')
            ->assertOk()
            ->assertSee('Kasir')
            ->assertSee('Barang Masuk')
            ->assertSee('Laporan')
            ->assertSee('Kelola User');
    }

    public function test_kasir_only_sees_menus_they_can_open(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Siti']))->get('/menu')
            ->assertOk()
            ->assertSee('Siti')
            ->assertSee('Kasir')
            ->assertSee('Riwayat Penjualan')
            ->assertSee('Produk')
            ->assertDontSee('Barang Masuk')
            ->assertDontSee('Laporan')
            ->assertDontSee('Kelola User');
    }

    public function test_guest_cannot_open_menu(): void
    {
        $this->get('/menu')->assertRedirect('/login');
    }
}
