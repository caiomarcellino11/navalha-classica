<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    /**
     * Gera dados fictícios válidos para um cliente.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('pt_BR');

        return [
            'nome' => $faker->name(),

            'telefone' => $faker->unique()
                ->numerify('199########'),

            'email' => $faker->unique()->safeEmail(),

            'data_nascimento' => $faker
                ->dateTimeBetween('-70 years', '-18 years')
                ->format('Y-m-d'),

            'observacoes' => null,
        ];
    }

    /**
     * Gera um cliente com preferências de atendimento.
     */
    public function comObservacoes(): static
    {
        return $this->state(fn (): array => [
            'observacoes' => fake()->randomElement([
                'Prefere atendimento no período da manhã.',
                'Prefere corte clássico.',
                'Prefere agendamentos aos sábados.',
                'Prefere atendimento no período da tarde.',
            ]),
        ]);
    }
}