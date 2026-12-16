<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FlashMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_and_error_flash_messages_are_shared_with_inertia_pages(): void
    {
        $user = User::factory()->umkm()->create();

        $this->actingAs($user)
            ->withSession(['success' => 'Berhasil disimpan.', 'error' => 'Gagal diproses.'])
            ->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.success', 'Berhasil disimpan.')
                ->where('flash.error', 'Gagal diproses.'));
    }

    public function test_flash_is_empty_when_session_has_no_message(): void
    {
        $user = User::factory()->umkm()->create();

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('flash.success', null)->where('flash.error', null));
    }

    public function test_default_locale_is_indonesian_for_auth_failures(): void
    {
        $this->assertSame('id', config('app.locale'));
        $this->assertStringContainsString('tidak sesuai', trans('auth.failed'));
    }
}
