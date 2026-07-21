<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserPreferencesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_mobile_preferences(): void
    {
        $user = User::factory()->create([
            'preferred_locale' => 'es',
            'preferred_theme' => 'system',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/preferences', [
            'preferred_locale' => 'en',
            'preferred_theme' => 'dark',
        ])->assertOk()
            ->assertJsonPath('user.preferred_locale', 'en')
            ->assertJsonPath('user.preferred_theme', 'dark');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'preferred_locale' => 'en',
            'preferred_theme' => 'dark',
        ]);
    }

    public function test_preferences_reject_unsupported_values(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/auth/preferences', [
            'preferred_locale' => 'fr',
            'preferred_theme' => 'neon',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['preferred_locale', 'preferred_theme']);
    }
}