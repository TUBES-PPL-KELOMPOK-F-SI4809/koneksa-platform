<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'account_status' => User::STATUS_ENABLED,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/app');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_disabled_user_cannot_authenticate(): void
    {
        $user = User::factory()->disabled()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $responseDashboard = $this->get('/dashboard');
        $responseDashboard->assertRedirect(route('login'));

        $responseProfile = $this->get('/profile');
        $responseProfile->assertRedirect(route('login'));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_login_rate_limiting_throttle_locks_out_after_too_many_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_login_ignores_cross_role_intended_url_and_logout_clears_session_id(): void
    {
        $umkm = User::factory()->umkm()->create();

        $this->withSession(['url.intended' => url('/admin/users')])
            ->post('/login', [
                'email' => $umkm->email,
                'password' => 'password',
            ])
            ->assertRedirect('/app');

        $this->assertNotNull($umkm->refresh()->current_session_id);

        $this->actingAs($umkm)->post('/logout')->assertRedirect('/');
        $this->assertNull($umkm->refresh()->current_session_id);
    }
}
