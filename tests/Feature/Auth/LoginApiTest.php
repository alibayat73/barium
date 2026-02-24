<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_login_returns_token_for_valid_credentials(): void
    {
        $user = User::query()->where('email', 'sender@barium.test')->firstOrFail();

        $response = $this->postJson('/api/login', [
            'email' => 'sender@barium.test',
            'password' => '123456789',
        ]);

        $response->assertOk()->assertJsonStructure(['token']);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'api-token',
        ]);
    }

    public function test_login_returns_401_for_wrong_password(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'sender@barium.test',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_login_returns_401_for_unknown_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'missing@example.com',
            'password' => '123456789',
        ]);

        $response->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_login_validation_errors_for_missing_fields(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);
    }
}
