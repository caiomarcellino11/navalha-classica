<?php

declare(strict_types=1);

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
    protected $model = User::class;

    /**
     * Senha padrão utilizada nos testes automatizados.
     */
    protected static ?string $password = null;

    /**
     * Define os dados fictícios do usuário.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Gera um usuário administrador.
     */
    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => 'admin',
        ]);
    }

    /**
     * Gera um usuário recepcionista.
     */
    public function recepcionista(): static
    {
        return $this->state(fn (): array => [
            'role' => 'recepcionista',
        ]);
    }

    /**
     * Gera um usuário barbeiro.
     */
    public function barbeiro(): static
    {
        return $this->state(fn (): array => [
            'role' => 'barbeiro',
        ]);
    }

    /**
     * Gera um usuário com e-mail não verificado.
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }
}