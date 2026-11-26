<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_opened(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke akunmu');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create(['username' => 'budi', 'password' => 'rahasia123']);

        $response = $this->post('/login', ['username' => 'budi', 'password' => 'rahasia123']);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_username_is_not_case_sensitive(): void
    {
        $user = User::factory()->create(['username' => 'budi', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => ' Budi ', 'password' => 'rahasia123']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::factory()->create(['username' => 'budi', 'password' => 'rahasia123']);

        $response = $this->from('/login')->post('/login', ['username' => 'budi', 'password' => 'salah']);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['username' => 'budi', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'budi', 'password' => 'rahasia123']);

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logged_in_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_admin_and_kasir_can_open_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
    }
}
