<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Kata sandi yang dipakai ulang pada setiap pembuatan pengguna.
     */
    protected static ?string $password;

    /**
     * Definisi default atribut pengguna.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'user',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Pengguna dengan peran admin; hanya untuk keperluan pengujian.
     */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }
}
