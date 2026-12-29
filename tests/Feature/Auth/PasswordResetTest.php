<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/lupa-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password?token='.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_password_reset_clears_must_change_password_and_logs_audit(): void
    {
        $user = User::factory()->pemda()->mustChangePassword()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => strtoupper($user->email),
            'password' => 'PasswordBaruPemda123!',
            'password_confirmation' => 'PasswordBaruPemda123!',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertFalse($user->refresh()->must_change_password);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'user.password_reset',
        ]);
    }

    public function test_disabled_user_cannot_request_or_complete_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->disabled()->create();
        $token = Password::createToken($user);

        $this->postJson('/lupa-password', ['email' => $user->email])->assertOk();
        Notification::assertNothingSent();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_forgot_password_returns_uniform_response_for_unknown_email(): void
    {
        $this->post('/lupa-password', ['email' => 'tidak-terdaftar@koneksa.id'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }
}
