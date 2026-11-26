<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_admin(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama', 'Pemilik Toko')
            ->expectsQuestion('Username', 'Pemilik')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();

        $admin = User::where('username', 'pemilik')->first();
        $this->assertNotNull($admin);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_command_fails_when_passwords_do_not_match(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama', 'Pemilik Toko')
            ->expectsQuestion('Username', 'pemilik')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'beda12345')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_fails_when_username_is_taken(): void
    {
        User::factory()->create(['username' => 'pemilik']);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama', 'Pemilik Toko')
            ->expectsQuestion('Username', 'pemilik')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
