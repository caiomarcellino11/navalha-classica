<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ItemCatalogo;
use Illuminate\Database\Seeder;
use RuntimeException;

class CatalogoSeeder extends Seeder
{
    /**
     * Popula o catálogo fictício da barbearia.
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException(
                'Seeder permitido apenas em desenvolvimento e testes.'
            );
        }

        $this->criarProdutos();
        $this->criarServicos();
    }

    /**
     * Cadastra os produtos e seus estoques iniciais.
     */
    private function criarProdutos(): void
    {
        $produtos = [
            [
                'nome' => 'Pomada Modeladora',
                'descricao' => 'Pomada para modelagem e finalização dos cabelos.',
                'categoria' => 'Finalização',
                'preco' => '39.90',
                'estoque' => 30,
            ],
            [
                'nome' => 'Óleo para Barba',
                'descricao' => 'Óleo hidratante para cuidados com a barba.',
                'categoria' => 'Cuidados com a barba',
                'preco' => '34.90',
                'estoque' => 25,
            ],
            [
                'nome' => 'Shampoo Masculino',
                'descricao' => 'Shampoo para limpeza diária dos cabelos.',
                'categoria' => 'Cuidados capilares',
                'preco' => '29.90',
                'estoque' => 20,
            ],
            [
                'nome' => 'Balm para Barba',
                'descricao' => 'Balm para hidratação e alinhamento da barba.',
                'categoria' => 'Cuidados com a barba',
                'preco' => '44.90',
                'estoque' => 15,
            ],
            [
                'nome' => 'Gel Fixador',
                'descricao' => 'Gel para fixação e modelagem dos cabelos.',
                'categoria' => 'Finalização',
                'preco' => '24.90',
                'estoque' => 40,
            ],
        ];

        foreach ($produtos as $produto) {
            ItemCatalogo::factory()
                ->produto()
                ->create([
                    ...$produto,
                    'status' => ItemCatalogo::STATUS_ATIVO,
                ]);
        }
    }

    /**
     * Cadastra os serviços e suas respectivas durações.
     */
    private function criarServicos(): void
    {
        $servicos = [
            [
                'nome' => 'Corte Masculino',
                'descricao' => 'Corte tradicional realizado por profissional.',
                'categoria' => 'Cabelo',
                'preco' => '40.00',
                'duracao_minutos' => 45,
            ],
            [
                'nome' => 'Barba Completa',
                'descricao' => 'Modelagem e acabamento completo da barba.',
                'categoria' => 'Barba',
                'preco' => '30.00',
                'duracao_minutos' => 30,
            ],
            [
                'nome' => 'Corte Degradê',
                'descricao' => 'Corte com transição gradual entre comprimentos.',
                'categoria' => 'Cabelo',
                'preco' => '50.00',
                'duracao_minutos' => 60,
            ],
            [
                'nome' => 'Corte e Barba',
                'descricao' => 'Atendimento combinado de cabelo e barba.',
                'categoria' => 'Combos',
                'preco' => '65.00',
                'duracao_minutos' => 75,
            ],
            [
                'nome' => 'Acabamento',
                'descricao' => 'Ajuste dos contornos e acabamento do corte.',
                'categoria' => 'Cabelo',
                'preco' => '20.00',
                'duracao_minutos' => 15,
            ],
        ];

        foreach ($servicos as $servico) {
            ItemCatalogo::factory()
                ->servico()
                ->create([
                    ...$servico,
                    'status' => ItemCatalogo::STATUS_ATIVO,
                ]);
        }
    }
}