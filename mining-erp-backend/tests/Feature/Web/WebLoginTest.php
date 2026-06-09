<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WebLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->get('/login')
            ->assertRedirect('/admin/login');
    }

    public function test_active_user_can_create_web_session(): void
    {
        $user = User::factory()->create([
            'email' => 'reviewer@test.local',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/admin/operations/validation');

        $this->assertAuthenticatedAs($user);
    }
}
