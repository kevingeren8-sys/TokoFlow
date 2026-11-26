<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function kasir(): User
    {
        return User::factory()->create();
    }

    public function test_admin_can_open_user_pages(): void
    {
        $admin = $this->admin();
        $kasir = $this->kasir();

        $this->actingAs($admin)->get('/users')->assertOk()->assertSee($kasir->username);
        $this->actingAs($admin)->get('/users/create')->assertOk();
        $this->actingAs($admin)->get("/users/{$kasir->id}/edit")->assertOk();
    }

    public function test_kasir_cannot_open_user_pages(): void
    {
        $kasir = $this->kasir();
        $other = $this->kasir();

        $this->actingAs($kasir)->get('/users')->assertForbidden();
        $this->actingAs($kasir)->get('/users/create')->assertForbidden();
        $this->actingAs($kasir)->get("/users/{$other->id}/edit")->assertForbidden();
    }

    public function test_kasir_cannot_create_or_update_users(): void
    {
        $kasir = $this->kasir();

        $this->actingAs($kasir)->post('/users', [
            'name' => 'Penyusup',
            'username' => 'penyusup',
            'role' => 'admin',
            'is_active' => '1',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertForbidden();

        $this->actingAs($kasir)->put("/users/{$kasir->id}", [
            'name' => $kasir->name,
            'username' => $kasir->username,
            'role' => 'admin',
            'is_active' => '1',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'penyusup']);
        $this->assertSame(Role::Kasir, $kasir->fresh()->role);
    }

    public function test_guest_cannot_open_user_pages(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_admin_can_create_kasir(): void
    {
        $response = $this->actingAs($this->admin())->post('/users', [
            'name' => 'Siti Kasir',
            'username' => 'Siti',
            'role' => 'kasir',
            'is_active' => '1',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/users');

        $user = User::where('username', 'siti')->first();
        $this->assertNotNull($user);
        $this->assertSame(Role::Kasir, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_username_must_be_unique(): void
    {
        $this->kasir()->update(['username' => 'siti']);

        $response = $this->actingAs($this->admin())->post('/users', [
            'name' => 'Siti Lain',
            'username' => 'siti',
            'role' => 'kasir',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_admin_can_update_user_and_keep_password_when_empty(): void
    {
        $kasir = User::factory()->create(['password' => 'passwordlama']);

        $this->actingAs($this->admin())->put("/users/{$kasir->id}", [
            'name' => 'Nama Baru',
            'username' => 'namabaru',
            'role' => 'kasir',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect('/users');

        $kasir->refresh();
        $this->assertSame('Nama Baru', $kasir->name);
        $this->assertFalse($kasir->is_active);
        $this->assertTrue(Hash::check('passwordlama', $kasir->password));
    }

    public function test_admin_can_reset_password(): void
    {
        $kasir = $this->kasir();

        $this->actingAs($this->admin())->put("/users/{$kasir->id}", [
            'name' => $kasir->name,
            'username' => $kasir->username,
            'role' => 'kasir',
            'is_active' => '1',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ]);

        $this->assertTrue(Hash::check('passwordbaru', $kasir->fresh()->password));
    }

    public function test_admin_cannot_deactivate_or_demote_themself(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'username' => $admin->username,
            'role' => 'kasir',
        ]);

        $response->assertSessionHasErrors(['role', 'is_active']);
        $admin->refresh();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
    }

    public function test_admin_can_search_users(): void
    {
        User::factory()->create(['name' => 'Andi Kasir', 'username' => 'andi']);
        User::factory()->create(['name' => 'Rina Kasir', 'username' => 'rina']);

        $this->actingAs($this->admin())->get('/users?search=andi')
            ->assertOk()
            ->assertSee('Andi Kasir')
            ->assertDontSee('Rina Kasir');
    }
}
