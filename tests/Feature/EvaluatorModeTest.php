<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EvaluatorModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_evaluator_mode_is_disabled_by_default_and_returns_404(): void
    {
        config(['app.evaluator' => false]);

        $this->get(route('landing'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('evaluator.enabled', false)
                ->where('evaluator.current_role', 'guest'));

        $this->post(route('evaluator.switch'), ['role' => 'umkm'])
            ->assertNotFound();
    }

    public function test_evaluator_mode_is_always_blocked_in_production_environment(): void
    {
        config(['app.evaluator' => true]);
        $this->app->detectEnvironment(fn (): string => 'production');

        User::factory()->umkm()->create();

        $this->get(route('landing'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('evaluator.enabled', false));

        $this->withSession(['_token' => 'eval-token'])
            ->post(route('evaluator.switch'), [
                '_token' => 'eval-token',
                'role' => 'umkm',
            ])
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_evaluator_can_switch_between_all_enabled_roles_and_guest_in_non_production(): void
    {
        config(['app.evaluator' => true]);

        User::factory()->umkm()->disabled()->create(['email' => 'disabled@umkm.id']);
        $preferredUmkm = User::factory()->umkm()->create(['email' => 'ahmad@kopiaroma.id']);
        $mitra = User::factory()->mitra()->create(['email' => 'mitra@telkom.co.id']);
        $pemda = User::factory()->pemda()->create(['email' => 'pemda@bandung.go.id']);
        $admin = User::factory()->admin()->create(['email' => 'admin@koneksa.id']);

        $this->get(route('landing'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('evaluator.enabled', true)
                ->where('evaluator.current_role', 'guest'));

        foreach ([
            ['role' => 'umkm', 'user' => $preferredUmkm],
            ['role' => 'mitra', 'user' => $mitra],
            ['role' => 'pemda', 'user' => $pemda],
            ['role' => 'admin', 'user' => $admin],
        ] as $case) {
            $this->post(route('evaluator.switch'), ['role' => $case['role']])
                ->assertRedirect(in_array($case['role'], ['pemda', 'admin'], true) ? '/pemda' : '/app');

            $this->assertAuthenticatedAs($case['user']);
        }

        $this->post(route('evaluator.switch'), ['role' => 'guest'])
            ->assertRedirect(route('landing'));

        $this->assertGuest();
    }

    public function test_evaluator_switch_handles_missing_role_user_and_invalid_role(): void
    {
        config(['app.evaluator' => true]);

        $this->post(route('evaluator.switch'), ['role' => 'mitra'])
            ->assertSessionHasErrors('evaluator');

        $this->post(route('evaluator.switch'), ['role' => 'super_hacker'])
            ->assertSessionHasErrors('role');
    }
}
