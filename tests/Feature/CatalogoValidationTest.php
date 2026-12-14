<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoValidationTest extends TestCase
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
            'teste-validacao-catalogo',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retorna os dados válidos de um produto.
     */
    private function dadosProduto(): array
    {
        return [
            'nome' => 'Pomada modeladora',
            'descricao' => 'Pomada para finalização de cabelos.',
            'tipo' => 'produto',
            'categoria' => 'Finalizadores',
            'preco' => '45.90',
            'status' => 'ativo',
            'estoque' => 25,
            'duracao_minutos' => null,
        ];
    }

    /**
     * Retorna os dados válidos de um serviço.
     */
    private function dadosServico(): array
    {
        return [
            'nome' => 'Corte degradê',
            'descricao' => 'Corte masculino com acabamento.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => 45,
        ];
    }

    /**
     * Define os cenários inválidos de cadastro.
     */
    public static function dadosInvalidos(): array
    {
        return [
            'nome obrigatorio' => [
                'produto', ['nome' => null], 'nome',
            ],

            'descricao obrigatoria' => [
                'produto', ['descricao' => null], 'descricao',
            ],

            'tipo obrigatorio' => [
                'produto', ['tipo' => null], 'tipo',
            ],

            'categoria obrigatoria' => [
                'produto', ['categoria' => null], 'categoria',
            ],

            'preco obrigatorio' => [
                'produto', ['preco' => null], 'preco',
            ],

            'status obrigatorio' => [
                'produto', ['status' => null], 'status',
            ],

            'nome muito extenso' => [
                'produto', ['nome' => str_repeat('a', 151)], 'nome',
            ],

            'descricao muito extensa' => [
                'produto',
                ['descricao' => str_repeat('a', 2001)],
                'descricao',
            ],

            'categoria muito extensa' => [
                'produto',
                ['categoria' => str_repeat('a', 101)],
                'categoria',
            ],

            'tipo invalido' => [
                'produto', ['tipo' => 'invalido'], 'tipo',
            ],

            'status invalido' => [
                'produto', ['status' => 'invalido'], 'status',
            ],

            'preco zero' => [
                'produto', ['preco' => '0.00'], 'preco',
            ],

            'preco negativo' => [
                'produto', ['preco' => '-10.00'], 'preco',
            ],

            'preco textual' => [
                'produto', ['preco' => 'abc'], 'preco',
            ],

            'preco com tres casas decimais' => [
                'produto', ['preco' => '45.999'], 'preco',
            ],

            'preco acima do limite' => [
                'produto', ['preco' => '100000000.00'], 'preco',
            ],

            'produto sem estoque' => [
                'produto', ['estoque' => null], 'estoque',
            ],

            'estoque negativo' => [
                'produto', ['estoque' => -1], 'estoque',
            ],

            'estoque decimal' => [
                'produto', ['estoque' => 1.5], 'estoque',
            ],

            'estoque acima do limite' => [
                'produto', ['estoque' => 2147483648], 'estoque',
            ],

            'produto com duracao' => [
                'produto',
                ['duracao_minutos' => 30],
                'duracao_minutos',
            ],

            'servico sem duracao' => [
                'servico',
                ['duracao_minutos' => null],
                'duracao_minutos',
            ],

            'duracao zero' => [
                'servico',
                ['duracao_minutos' => 0],
                'duracao_minutos',
            ],

            'duracao negativa' => [
                'servico',
                ['duracao_minutos' => -10],
                'duracao_minutos',
            ],

            'duracao decimal' => [
                'servico',
                ['duracao_minutos' => 30.5],
                'duracao_minutos',
            ],

            'duracao acima do limite' => [
                'servico',
                ['duracao_minutos' => 2147483648],
                'duracao_minutos',
            ],

            'servico com estoque' => [
                'servico', ['estoque' => 10], 'estoque',
            ],
        ];
    }

    /**
     * Rejeita dados inválidos sem persistir registros.
     */
    #[DataProvider('dadosInvalidos')]
    public function test_rejeitar_cadastro_invalido(
        string $tipo,
        array $alteracoes,
        string $campo
    ): void {
        $headers = $this->autenticarAdministrador();

        $base = $tipo === 'produto'
            ? $this->dadosProduto()
            : $this->dadosServico();

        $dados = array_replace($base, $alteracoes);

        $this->postJson('/api/catalogo', $dados, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $this->assertDatabaseCount('catalogo_itens', 0);
    }

    /**
     * Impede a atualização parcial com estoque negativo.
     */
    public function test_rejeitar_patch_com_estoque_negativo(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = ItemCatalogo::create($this->dadosProduto());

        $dadosOriginais = $item->getRawOriginal();

        $this->patchJson(
            "/api/catalogo/{$item->id}",
            ['estoque' => -5],
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['estoque']);

        $this->assertDatabaseHas(
            'catalogo_itens',
            $dadosOriginais
        );
    }

    /**
     * Impede a atualização parcial com preço inválido.
     */
    public function test_rejeitar_patch_com_preco_invalido(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = ItemCatalogo::create($this->dadosProduto());

        $dadosOriginais = $item->getRawOriginal();

        $this->patchJson(
            "/api/catalogo/{$item->id}",
            ['preco' => '0.00'],
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['preco']);

        $this->assertDatabaseHas(
            'catalogo_itens',
            $dadosOriginais
        );
    }

    /**
     * Impede a conversão inconsistente entre tipos.
     */
    public function test_rejeitar_conversao_inconsistente(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = ItemCatalogo::create($this->dadosProduto());

        $dadosOriginais = $item->getRawOriginal();

        $this->patchJson(
            "/api/catalogo/{$item->id}",
            ['tipo' => 'servico'],
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'estoque',
                'duracao_minutos',
            ]);

        $this->assertDatabaseHas(
            'catalogo_itens',
            $dadosOriginais
        );
    }

    /**
     * Exige os campos obrigatórios na atualização completa.
     */
    public function test_rejeitar_put_incompleto(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = ItemCatalogo::create($this->dadosProduto());

        $dadosOriginais = $item->getRawOriginal();

        $this->putJson(
            "/api/catalogo/{$item->id}",
            ['preco' => '50.00'],
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nome',
                'descricao',
                'tipo',
                'categoria',
                'status',
            ]);

        $this->assertDatabaseHas(
            'catalogo_itens',
            $dadosOriginais
        );
    }

    /**
     * Permite produto com estoque zero, mas indisponível.
     */
    public function test_aceitar_produto_sem_unidades(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = array_replace($this->dadosProduto(), [
            'estoque' => 0,
            'preco' => '0.01',
        ]);

        $this->postJson('/api/catalogo', $dados, $headers)
            ->assertCreated()
            ->assertJsonPath('item.estoque', 0)
            ->assertJsonPath('item.preco', '0.01')
            ->assertJsonPath('item.disponivel', false);

        $this->assertDatabaseCount('catalogo_itens', 1);
    }

    /**
     * Permite cadastrar um serviço inativo.
     */
    public function test_aceitar_servico_inativo(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = array_replace($this->dadosServico(), [
            'status' => 'inativo',
        ]);

        $this->postJson('/api/catalogo', $dados, $headers)
            ->assertCreated()
            ->assertJsonPath('item.status', 'inativo')
            ->assertJsonPath('item.disponivel', false);

        $this->assertDatabaseCount('catalogo_itens', 1);
    }
}