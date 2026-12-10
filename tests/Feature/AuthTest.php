<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register(): void
    {
        $this->post('/register', [
            'name' => 'Ayesha', 'email' => 'ayesha@example.com', 'role' => 'customer',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::where('email', 'ayesha@example.com')->first();
        $this->assertSame('customer', $user->role);
        $this->assertNotSame('secret123', $user->password, 'password is hashed');
    }

    public function test_a_store_owner_is_sent_to_create_their_store(): void
    {
        $this->post('/register', [
            'name' => 'Owner', 'email' => 'owner@example.com', 'role' => 'store_owner',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('owner.store.create'));
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->post('/register', [
            'name' => 'Hacker', 'email' => 'h@example.com', 'role' => 'admin',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('role');
        $this->assertGuest();
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->post('/register', [
            'name' => 'A', 'email' => 'a@example.com', 'role' => 'customer',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
    }

    public function test_users_are_redirected_by_role_after_login(): void
    {
        $admin = User::factory()->admin()->create();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_fails(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_users_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_user_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get('/lists')->assertRedirect(route('login'));
    }

    public function test_guests_are_sent_to_login_for_private_pages(): void
    {
        $this->get('/lists')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_users_can_update_profile_and_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => '0300'])->assertSessionHasNoErrors();
        $this->assertSame('New Name', $user->fresh()->name);

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasNoErrors();
    }
}
