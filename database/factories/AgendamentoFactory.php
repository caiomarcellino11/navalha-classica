<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agendamento>
 */
class AgendamentoFactory extends Factory
{
    protected $model = Agendamento::class;

    /**
     * Define os dados básicos de um agendamento.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now('UTC')
            ->toImmutable()
            ->addDay()
            ->setTime(14, 0);

        return [
            'cliente_id' => Cliente::factory(),

            'barbeiro_id' => User::factory()->barbeiro(),

            'inicio' => $inicio,

            'fim' => $inicio->addMinutes(45),

            'valor_total' => '40.00',

            'status' => Agendamento::STATUS_PENDENTE,

            'observacoes' => null,
        ];
    }

    /**
     * Gera um agendamento confirmado.
     */
    public function confirmado(): static
    {
        return $this->state(fn(): array => [
            'status' => Agendamento::STATUS_CONFIRMADO,
        ]);
    }

    /**
     * Gera um agendamento concluído no passado.
     */
    public function concluido(): static
    {
        $inicio = now('UTC')
            ->toImmutable()
            ->subDay()
            ->setTime(14, 0);

        return $this->state(fn(): array => [
            'inicio' => $inicio,
            'fim' => $inicio->addMinutes(45),
            'status' => Agendamento::STATUS_CONCLUIDO,
        ]);
    }

    /**
     * Gera um agendamento cancelado.
     */
    public function cancelado(): static
    {
        return $this->state(fn(): array => [
            'status' => Agendamento::STATUS_CANCELADO,
        ]);
    }

    /**
     * Gera um agendamento com observações.
     */
    public function comObservacoes(): static
    {
        return $this->state(fn(): array => [
            'observacoes' => fake()->randomElement([
                'Cliente prefere atendimento pela manhã.',
                'Cliente solicitou corte clássico.',
                'Cliente possui preferência pelo profissional.',
            ]),
        ]);
    }

    /**
     * Gera um agendamento com o serviço padrão vinculado.
     */
    public function comServicoPadrao(): static
    {
        return $this->has(
            AgendamentoItemFactory::new(),
            'itens'
        );
    }
}
