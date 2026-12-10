<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'candidate',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertSame(UserRole::Candidate, User::firstWhere('email', 'test@example.com')->role);
    }

    public function test_users_can_register_as_employer(): void
    {
        $this->post('/register', [
            'name' => 'Hiring Manager',
            'email' => 'hr@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'employer',
        ]);

        $this->assertSame(UserRole::Employer, User::firstWhere('email', 'hr@example.com')->role);
    }

    public function test_admin_role_cannot_be_self_assigned_at_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_role_is_required(): void
    {
        $this->post('/register', [
            'name' => 'No Role',
            'email' => 'norole@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('role');
    }
}
