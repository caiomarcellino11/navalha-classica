<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Resources\ItemCatalogoResource;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Atributos autorizados nas respostas do catálogo.
     */
    private const CAMPOS_PERMITIDOS = [
        'id',
        'nome',
        'descricao',
        'tipo',
        'categoria',
        'preco',
        'status',
        'duracao_minutos',
        'estoque',
        'disponivel',
        'created_at',
        'updated_at',
    ];

    /**
     * Cria um administrador autenticado.
     */
    private function autenticarAdministrador(): array
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $usuario->createToken(
            'teste-resource-catalogo',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retorna os dados fictícios de um produto.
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
     * Cria um item no banco isolado.
     */
    private function criarItem(array $dados = []): ItemCatalogo
    {
        return ItemCatalogo::create(
            array_replace($this->dadosProduto(), $dados)
        )->refresh();
    }

    /**
     * Verifica se apenas os campos autorizados foram retornados.
     */
    private function verificarCampos(array $dados): void
    {
        $this->assertEqualsCanonicalizing(
            self::CAMPOS_PERMITIDOS,
            array_keys($dados)
        );
    }

    /**
     * Verifica os atributos da listagem paginada.
     */
    public function test_listagem_retorna_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarItem();

        $response = $this->getJson('/api/catalogo', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $item->id)
            ->assertJsonPath('data.0.preco', '45.90');

        $this->verificarCampos(
            $response->json('data.0')
        );
    }

    /**
     * Verifica os atributos da consulta individual.
     */
    public function test_consulta_retorna_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarItem();

        $response = $this->getJson(
            "/api/catalogo/{$item->id}",
            $headers
        )->assertOk()
            ->assertJsonPath('id', $item->id)
            ->assertJsonPath('preco', '45.90')
            ->assertJsonPath('estoque', 25)
            ->assertJsonPath('duracao_minutos', null);

        $this->verificarCampos($response->json());
    }

    /**
     * Verifica os atributos retornados após o cadastro.
     */
    public function test_cadastro_retorna_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();

        $response = $this->postJson(
            '/api/catalogo',
            $this->dadosProduto(),
            $headers
        )->assertCreated()
            ->assertJsonPath('item.nome', 'Pomada modeladora')
            ->assertJsonPath('item.preco', '45.90')
            ->assertJsonPath('item.disponivel', true);

        $this->verificarCampos(
            $response->json('item')
        );
    }

    /**
     * Verifica os atributos retornados após a atualização.
     */
    public function test_atualizacao_retorna_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarItem();

        $response = $this->patchJson(
            "/api/catalogo/{$item->id}",
            ['preco' => '55.90', 'estoque' => 15],
            $headers
        )->assertOk()
            ->assertJsonPath('item.preco', '55.90')
            ->assertJsonPath('item.estoque', 15);

        $this->verificarCampos(
            $response->json('item')
        );
    }

    /**
     * Garante que atributos internos não sejam expostos.
     */
    public function test_resource_nao_expoe_atributos_internos(): void
    {
        $item = $this->criarItem();

        $item->forceFill([
            'campo_interno' => 'Informação interna fictícia.',
            'codigo_privado' => 'codigo-ficticio',
            'preco_custo' => '20.00',
        ]);

        $request = Request::create(
            "/api/catalogo/{$item->id}",
            'GET'
        );

        $dados = (new ItemCatalogoResource($item))
            ->resolve($request);

        $this->verificarCampos($dados);

        $this->assertArrayNotHasKey('campo_interno', $dados);
        $this->assertArrayNotHasKey('codigo_privado', $dados);
        $this->assertArrayNotHasKey('preco_custo', $dados);
        $this->assertSame($item->id, $dados['id']);
        $this->assertSame('45.90', $dados['preco']);
    }

    /**
     * Define os cenários de disponibilidade do catálogo.
     */
    public static function cenariosDisponibilidade(): array
    {
        return [
            'produto ativo com estoque' => [
                [
                    'tipo' => 'produto',
                    'status' => 'ativo',
                    'estoque' => 25,
                ],
                true,
            ],

            'produto ativo sem estoque' => [
                [
                    'tipo' => 'produto',
                    'status' => 'ativo',
                    'estoque' => 0,
                ],
                false,
            ],

            'produto inativo com estoque' => [
                [
                    'tipo' => 'produto',
                    'status' => 'inativo',
                    'estoque' => 25,
                ],
                false,
            ],

            'servico ativo' => [
                [
                    'tipo' => 'servico',
                    'status' => 'ativo',
                    'estoque' => null,
                    'duracao_minutos' => 45,
                ],
                true,
            ],

            'servico inativo' => [
                [
                    'tipo' => 'servico',
                    'status' => 'inativo',
                    'estoque' => null,
                    'duracao_minutos' => 45,
                ],
                false,
            ],
        ];
    }

    /**
     * Verifica a disponibilidade calculada pelo Model e Resource.
     */
    #[DataProvider('cenariosDisponibilidade')]
    public function test_disponibilidade_do_item(
        array $dados,
        bool $disponivel
    ): void {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarItem($dados);

        $this->assertSame(
            $disponivel,
            $item->isDisponivel()
        );

        $this->getJson(
            "/api/catalogo/{$item->id}",
            $headers
        )->assertOk()
            ->assertJsonPath('disponivel', $disponivel)
            ->assertJsonPath('status', $item->status)
            ->assertJsonPath('estoque', $item->estoque)
            ->assertJsonPath(
                'duracao_minutos',
                $item->duracao_minutos
            );
    }
}