<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Buat akun Veloa');
    }

    public function test_new_users_can_register_and_are_sent_to_the_assessment(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pengguna Uji',
            'email' => 'pengguna@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ]);

        $response->assertRedirect(route('onboarding.show'));
        $this->assertAuthenticated();

        $user = User::firstWhere('email', 'pengguna@contoh.test');

        $this->assertNotNull($user);
        $this->assertSame('Pengguna Uji', $user->name);
        $this->assertSame('user', $user->role);
    }

    public function test_password_is_stored_as_a_hash_and_never_in_plain_text(): void
    {
        $this->post('/register', [
            'name' => 'Pengguna Uji',
            'email' => 'hash@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ]);

        $stored = User::firstWhere('email', 'hash@contoh.test')->getRawOriginal('password');

        $this->assertNotSame('rahasia12345', $stored);
        $this->assertTrue(Hash::check('rahasia12345', $stored));
    }

    public function test_role_cannot_be_escalated_through_the_public_form(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'admin@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
            'role' => 'admin',
        ]);

        $this->assertSame('user', User::firstWhere('email', 'admin@contoh.test')->role);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'sudah@contoh.test']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Pengguna Lain',
            'email' => 'sudah@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'sudah@contoh.test')->count());
        $this->assertGuest();
    }

    public function test_invalid_email_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Pengguna Uji',
            'email' => 'bukan-email',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_must_meet_minimum_rules(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Pengguna Uji',
            'email' => 'pendek@contoh.test',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_must_match(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Pengguna Uji',
            'email' => 'beda@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia54321',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_required_fields_are_validated(): void
    {
        $response = $this->from('/register')->post('/register', []);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_name_is_limited_to_one_hundred_characters(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => str_repeat('a', 101),
            'email' => 'panjang@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_authenticated_users_are_redirected_away_from_register(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/register')
            ->assertRedirect(route('dashboard'));
    }
}
