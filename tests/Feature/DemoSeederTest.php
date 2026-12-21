<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_demo_bisa_login_dan_seeder_aman_dijalankan_ulang(): void
    {
        $this->seed(DemoSeeder::class);
        $salesCount = Sale::count();
        $this->seed(DemoSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertGreaterThan(0, $salesCount);
        $this->assertSame($salesCount, Sale::count());

        foreach (['demo', 'kasir_demo'] as $username) {
            $this->post('/login', ['username' => $username, 'password' => 'tokoflow123']);
            $this->assertAuthenticatedAs(User::where('username', $username)->first());
            auth()->logout();
        }
    }
}
