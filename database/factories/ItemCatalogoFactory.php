<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ItemCatalogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemCatalogo>
 */
class ItemCatalogoFactory extends Factory
{
    protected $model = ItemCatalogo::class;

    /**
     * Define os dados padrão de um produto.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->randomElement([
                'Pomada Modeladora',
                'Óleo para Barba',
                'Shampoo Masculino',
                'Balm para Barba',
                'Gel Fixador',
                'Cera Modeladora',
            ]),

            'descricao' => 'Produto para cuidados pessoais.',
            'tipo' => ItemCatalogo::TIPO_PRODUTO,
            'categoria' => 'Cuidados masculinos',

            'preco' => number_format(
                fake()->randomFloat(2, 15, 150),
                2,
                '.',
                ''
            ),

            'status' => ItemCatalogo::STATUS_ATIVO,
            'duracao_minutos' => null,
            'estoque' => fake()->numberBetween(1, 100),
        ];
    }

    /**
     * Gera um produto com estoque disponível.
     */
    public function produto(): static
    {
        return $this->state(fn (): array => [
            'nome' => fake()->randomElement([
                'Pomada Modeladora',
                'Óleo para Barba',
                'Shampoo Masculino',
            ]),
            'descricao' => 'Produto para cuidados pessoais.',
            'tipo' => ItemCatalogo::TIPO_PRODUTO,
            'categoria' => 'Cuidados masculinos',
            'duracao_minutos' => null,
            'estoque' => fake()->numberBetween(1, 100),
        ]);
    }

    /**
     * Gera um serviço com duração definida.
     */
    public function servico(): static
    {
        return $this->state(fn (): array => [
            'nome' => fake()->randomElement([
                'Corte Masculino',
                'Barba Completa',
                'Corte Degradê',
                'Corte e Barba',
                'Acabamento',
            ]),

            'descricao' => 'Serviço profissional de barbearia.',
            'tipo' => ItemCatalogo::TIPO_SERVICO,
            'categoria' => 'Barbearia',

            'preco' => number_format(
                fake()->randomFloat(2, 20, 100),
                2,
                '.',
                ''
            ),

            'duracao_minutos' => fake()->randomElement([
                15,
                30,
                45,
                60,
                90,
            ]),

            'estoque' => null,
        ]);
    }

    /**
     * Gera um item inativo.
     */
    public function inativo(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemCatalogo::STATUS_INATIVO,
        ]);
    }

    /**
     * Gera um produto sem unidades disponíveis.
     */
    public function semEstoque(): static
    {
        return $this->produto()->state(fn (): array => [
            'estoque' => 0,
        ]);
    }
}