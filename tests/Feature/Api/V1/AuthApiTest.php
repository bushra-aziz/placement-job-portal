<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_scoped_bearer_token_without_sensitive_fields(): void
    {
        $user = User::factory()->employer()->create(['email' => 'hr@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'hr@example.com',
            'password' => 'password',
            'device_name' => 'postman',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at', 'abilities', 'user' => ['id', 'name', 'email', 'role']]])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.role', 'employer')
            ->assertJsonPath('data.abilities', ['opportunities:write', 'applications:read'])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertNotNull(PersonalAccessToken::firstWhere('tokenable_id', $user->id)->expires_at);
    }

    public function test_wrong_password_returns_401(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong', 'device_name' => 'x'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid credentials.']);
    }

    public function test_login_validation_returns_422_with_field_errors(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['email', 'password', 'device_name']]);
    }

    public function test_suspended_user_cannot_get_a_token(): void
    {
        $user = User::factory()->create(['email' => 'banned@example.com']);
        $user->forceFill(['suspended_at' => now()])->save();

        $this->postJson('/api/v1/auth/login', ['email' => 'banned@example.com', 'password' => 'password', 'device_name' => 'x'])
            ->assertForbidden();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        User::factory()->candidate()->create(['email' => 'cand@example.com']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'cand@example.com', 'password' => 'password', 'device_name' => 'x'])
            ->json('data.token');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(0, PersonalAccessToken::count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_protected_endpoint_without_token_returns_json_401(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated. Send a valid Bearer token.']);
    }
}
