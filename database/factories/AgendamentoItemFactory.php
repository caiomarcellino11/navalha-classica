<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Agendamento;
use App\Models\AgendamentoItem;
use App\Models\ItemCatalogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgendamentoItem>
 */
class AgendamentoItemFactory extends Factory
{
    protected $model = AgendamentoItem::class;

    /**
     * Gera um item de serviço com dados históricos consistentes.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agendamento_id' => Agendamento::factory(),

            'item_catalogo_id' => ItemCatalogo::factory()
                ->servico()
                ->state([
                    'nome' => 'Corte Masculino',
                    'preco' => '40.00',
                    'duracao_minutos' => 45,
                ]),

            'nome_item' => 'Corte Masculino',

            'tipo_item' => ItemCatalogo::TIPO_SERVICO,

            'quantidade' => 1,

            'preco_unitario' => '40.00',

            'duracao_minutos' => 45,

            'subtotal' => '40.00',
        ];
    }
}