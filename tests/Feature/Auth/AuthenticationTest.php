<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Veloa');
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'pelari@contoh.test']);

        $response = $this->post('/login', [
            'email' => 'pelari@contoh.test',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_session_is_regenerated_after_login(): void
    {
        User::factory()->create(['email' => 'sesi@contoh.test']);

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', [
            'email' => 'sesi@contoh.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotSame($before, session()->getId());
    }

    public function test_users_cannot_authenticate_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'pelari@contoh.test']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'pelari@contoh.test',
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_error_message_does_not_reveal_whether_the_email_exists(): void
    {
        User::factory()->create(['email' => 'terdaftar@contoh.test']);

        $this->post('/login', [
            'email' => 'terdaftar@contoh.test',
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

        $this->post('/login', [
            'email' => 'tidak-terdaftar@contoh.test',
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
    }

    public function test_empty_credentials_are_rejected_by_validation(): void
    {
        $response = $this->from('/login')->post('/login', []);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_malformed_email_is_rejected(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'bukan-email',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create(['email' => 'batas@contoh.test']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'batas@contoh.test',
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from('/login')->post('/login', [
            'email' => 'batas@contoh.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            session('errors')->first('email')
        );
    }

    public function test_rate_limiter_is_cleared_after_a_successful_login(): void
    {
        User::factory()->create(['email' => 'bersih@contoh.test']);

        $this->post('/login', ['email' => 'bersih@contoh.test', 'password' => 'salah']);
        $this->post('/login', ['email' => 'bersih@contoh.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame(
            0,
            RateLimiter::attempts(strtolower('bersih@contoh.test').'|127.0.0.1')
        );
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_users_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('landing'));

        $this->assertGuest();
    }
}
