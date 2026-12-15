<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoListagemTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um administrador autenticado.
     */
    private function autenticarAdministrador(): array
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $usuario->createToken(
            'teste-listagem-catalogo',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Cria um item fictício no banco isolado.
     */
    private function criarItem(array $dados = []): ItemCatalogo
    {
        return ItemCatalogo::create(array_replace([
            'nome' => 'Produto de teste',
            'descricao' => 'Item fictício para validação.',
            'tipo' => 'produto',
            'categoria' => 'Cosméticos',
            'preco' => '45.90',
            'status' => 'ativo',
            'estoque' => 10,
            'duracao_minutos' => null,
        ], $dados));
    }

    /**
     * Cria produtos e serviços para testar os filtros.
     */
    private function prepararCatalogo(): void
    {
        $this->criarItem([
            'nome' => 'Pomada modeladora',
            'categoria' => 'Finalizadores',
            'preco' => '100.00',
            'status' => 'inativo',
        ]);

        $this->criarItem([
            'nome' => 'Corte degradê',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);

        $this->criarItem([
            'nome' => 'Shampoo masculino',
            'preco' => '9.90',
        ]);

        $this->criarItem([
            'nome' => 'Barba terapia',
            'tipo' => 'servico',
            'categoria' => 'Barba',
            'preco' => '30.00',
            'estoque' => null,
            'duracao_minutos' => 30,
        ]);

        $this->criarItem([
            'nome' => 'Óleo para barba',
            'preco' => '35.90',
        ]);
    }

    /**
     * Define os filtros válidos e os resultados esperados.
     */
    public static function filtrosValidos(): array
    {
        return [
            'listar todos' => [
                [],
                [
                    'Barba terapia',
                    'Corte degradê',
                    'Pomada modeladora',
                    'Shampoo masculino',
                    'Óleo para barba',
                ],
            ],

            'filtrar produtos' => [
                ['tipo' => 'produto'],
                [
                    'Pomada modeladora',
                    'Shampoo masculino',
                    'Óleo para barba',
                ],
            ],

            'filtrar servicos' => [
                ['tipo' => 'servico'],
                [
                    'Barba terapia',
                    'Corte degradê',
                ],
            ],

            'filtrar categoria' => [
                ['categoria' => 'Cosméticos'],
                [
                    'Shampoo masculino',
                    'Óleo para barba',
                ],
            ],

            'filtrar ativos' => [
                ['status' => 'ativo'],
                [
                    'Barba terapia',
                    'Corte degradê',
                    'Shampoo masculino',
                    'Óleo para barba',
                ],
            ],

            'filtrar inativos' => [
                ['status' => 'inativo'],
                ['Pomada modeladora'],
            ],

            'buscar pelo nome' => [
                ['busca' => 'barba'],
                [
                    'Barba terapia',
                    'Óleo para barba',
                ],
            ],

            'buscar sem resultados' => [
                ['busca' => 'Inexistente'],
                [],
            ],

            'ordenar menor preco' => [
                ['ordenar_preco' => 'asc'],
                [
                    'Shampoo masculino',
                    'Barba terapia',
                    'Óleo para barba',
                    'Corte degradê',
                    'Pomada modeladora',
                ],
            ],

            'ordenar maior preco' => [
                ['ordenar_preco' => 'desc'],
                [
                    'Pomada modeladora',
                    'Corte degradê',
                    'Óleo para barba',
                    'Barba terapia',
                    'Shampoo masculino',
                ],
            ],
        ];
    }

    /**
     * Verifica filtros, busca e ordenação do catálogo.
     */
    #[DataProvider('filtrosValidos')]
    public function test_listar_catalogo_com_filtros(
        array $filtros,
        array $nomesEsperados
    ): void {
        $headers = $this->autenticarAdministrador();
        $this->prepararCatalogo();

        $url = '/api/catalogo';

        if ($filtros !== []) {
            $url .= '?'.http_build_query($filtros);
        }

        $response = $this->getJson($url, $headers)
            ->assertOk()
            ->assertJsonCount(count($nomesEsperados), 'data')
            ->assertJsonPath('total', count($nomesEsperados));

        $nomes = array_column(
            $response->json('data'),
            'nome'
        );

        if (isset($filtros['ordenar_preco'])) {
            $this->assertSame($nomesEsperados, $nomes);
            return;
        }

        $this->assertEqualsCanonicalizing(
            $nomesEsperados,
            $nomes
        );
    }

    /**
     * Verifica a listagem quando não existem itens.
     */
    public function test_catalogo_vazio(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->getJson('/api/catalogo', $headers)
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15);
    }

    /**
     * Verifica o limite padrão da paginação.
     */
    public function test_paginacao_padrao(): void
    {
        $headers = $this->autenticarAdministrador();

        for ($i = 1; $i <= 16; $i++) {
            $this->criarItem([
                'nome' => sprintf('Produto %02d', $i),
            ]);
        }

        $this->getJson('/api/catalogo', $headers)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('total', 16)
            ->assertJsonPath('last_page', 2);
    }

    /**
     * Verifica a paginação personalizada.
     */
    public function test_paginacao_personalizada(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarItem(['nome' => 'Produto C']);
        $this->criarItem(['nome' => 'Produto A']);
        $this->criarItem(['nome' => 'Produto B']);

        $this->getJson(
            '/api/catalogo?per_page=2&page=2',
            $headers
        )->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.nome', 'Produto C');
    }

    /**
     * Verifica a combinação de filtros e paginação.
     */
    public function test_combinar_filtros_e_paginacao(): void
    {
        $headers = $this->autenticarAdministrador();
        $this->prepararCatalogo();

        $filtros = [
            'tipo' => 'produto',
            'categoria' => 'Cosméticos',
            'status' => 'ativo',
            'ordenar_preco' => 'asc',
            'per_page' => 1,
            'page' => 1,
        ];

        $response = $this->getJson(
            '/api/catalogo?'.http_build_query($filtros),
            $headers
        )->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.nome', 'Shampoo masculino');

        parse_str(
            parse_url(
                $response->json('next_page_url'),
                PHP_URL_QUERY
            ),
            $parametros
        );

        $this->assertSame('produto', $parametros['tipo']);
        $this->assertSame('Cosméticos', $parametros['categoria']);
        $this->assertSame('ativo', $parametros['status']);
        $this->assertSame('asc', $parametros['ordenar_preco']);
        $this->assertSame('1', $parametros['per_page']);
        $this->assertSame('2', $parametros['page']);
    }

    /**
     * Verifica a ordenação pelo ID quando os nomes são iguais.
     */
    public function test_ordenacao_consistente(): void
    {
        $headers = $this->autenticarAdministrador();

        $primeiro = $this->criarItem();
        $segundo = $this->criarItem();

        $this->getJson('/api/catalogo', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $primeiro->id)
            ->assertJsonPath('data.1.id', $segundo->id);
    }

    /**
     * Define os parâmetros inválidos de listagem.
     */
    public static function filtrosInvalidos(): array
    {
        return [
            'tipo invalido' => [
                ['tipo' => 'invalido'], 'tipo',
            ],

            'status invalido' => [
                ['status' => 'invalido'], 'status',
            ],

            'categoria extensa' => [
                ['categoria' => str_repeat('a', 101)],
                'categoria',
            ],

            'ordenacao invalida' => [
                ['ordenar_preco' => 'invalido'],
                'ordenar_preco',
            ],

            'busca extensa' => [
                ['busca' => str_repeat('a', 101)],
                'busca',
            ],

            'busca como array' => [
                ['busca' => ['produto']], 'busca',
            ],

            'pagina zero' => [
                ['page' => 0], 'page',
            ],

            'pagina textual' => [
                ['page' => 'abc'], 'page',
            ],

            'pagina acima do limite' => [
                ['page' => 1000001], 'page',
            ],

            'quantidade zero' => [
                ['per_page' => 0], 'per_page',
            ],

            'quantidade acima do limite' => [
                ['per_page' => 101], 'per_page',
            ],

            'quantidade decimal' => [
                ['per_page' => 1.5], 'per_page',
            ],
        ];
    }

    /**
     * Rejeita filtros inválidos com HTTP 422.
     */
    #[DataProvider('filtrosInvalidos')]
    public function test_rejeitar_filtros_invalidos(
        array $filtros,
        string $campo
    ): void {
        $headers = $this->autenticarAdministrador();

        $this->getJson(
            '/api/catalogo?'.http_build_query($filtros),
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
    }
}