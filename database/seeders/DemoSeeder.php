<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Akun dan data contoh untuk demo online (dijalankan otomatis saat deploy).
 * Kalau akun demo sudah ada, seeder ini tidak mengubah apa pun.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'tokoflow123';

    public function run(): void
    {
        if (User::where('username', 'demo')->exists()) {
            return;
        }

        DB::transaction(function () {
            $this->createUser('Admin Demo', 'demo', Role::Admin);
            $this->createUser('Kasir Demo', 'kasir_demo', Role::Kasir);

            $this->call(SampleShopSeeder::class);
        });
    }

    private function createUser(string $name, string $username, Role $role): void
    {
        User::create([
            'name' => $name,
            'username' => $username,
            'password' => self::PASSWORD,
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
