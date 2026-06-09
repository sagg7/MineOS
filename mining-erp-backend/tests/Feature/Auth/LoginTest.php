<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_and_receive_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@mining-erp.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'roles', 'permissions'],
            ]);

        self::assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@mining-erp.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@mining-erp.test',
            'password' => 'bad-password',
        ])->assertStatus(422);
    }

    public function test_login_rejects_inactive_user(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@mining-erp.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@mining-erp.test',
            'password' => 'password',
        ])->assertForbidden();
    }
}
