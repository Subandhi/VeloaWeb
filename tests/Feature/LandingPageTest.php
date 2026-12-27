<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_publicly_accessible(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Latihan endurance yang')
            ->assertSee('Veloa Goal')
            ->assertSee('Veloa Gap')
            ->assertSee('Veloa Journey')
            ->assertSee('Veloa Today')
            ->assertSee('Veloa Log');
    }

    public function test_landing_page_links_to_login_and_register(): void
    {
        $response = $this->get('/');

        $response->assertSee(route('login'), false);
        $response->assertSee(route('register'), false);
    }

    public function test_landing_page_does_not_expose_private_navigation(): void
    {
        $this->get('/')
            ->assertDontSee('Keluar')
            ->assertDontSee('Halo,');
    }

    public function test_landing_page_shows_dashboard_call_to_action_when_authenticated(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Lanjut ke Aplikasi');
    }

    public function test_private_routes_require_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/onboarding')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_open_onboarding_and_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/onboarding')->assertOk()->assertSee('Asesmen kemampuan awal');
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($user->name);
    }
}
