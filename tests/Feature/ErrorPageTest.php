<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_renders_branded_404(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_forbidden_role_access_renders_branded_403_with_custom_message(): void
    {
        $umkm = User::factory()->umkm()->create();

        $this->actingAs($umkm)->get('/pemda/dashboard')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403)->has('message'));
    }

    public function test_json_requests_keep_json_error_responses(): void
    {
        $this->getJson('/halaman-yang-tidak-ada')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_method_not_allowed_renders_branded_error_page(): void
    {
        $user = User::factory()->umkm()->create();

        $this->actingAs($user)->get('/app/profil/publikasi')
            ->assertStatus(405)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 405));
    }
}
