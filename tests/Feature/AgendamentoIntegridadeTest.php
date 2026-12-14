<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\CatalogoController;
use App\Http\Requests\UpdateItemCatalogoRequest;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use App\Services\AgendamentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Tests\TestCase;

class AgendamentoIntegridadeTest extends TestCase
{
    use RefreshDatabase;

    private AgendamentoService $service;
    private Cliente $cliente;
    private User $barbeiro;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AgendamentoService::class);

        $this->prepararAutenticacao();
        $this->prepararCliente();
        $this->prepararCatalogo();
    }

    /**
     * Prepara a autenticação com um token real.
     */
    private function prepararAutenticacao(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $token = $admin->createToken('teste-integridade')
            ->plainTextToken;

        $this->withToken($token);
    }

    private function prepararCliente(): void
    {
        $this->cliente = Cliente::create([
            'nome' => 'Cliente de teste',
            'telefone' => '19900000001',
            'email' => 'cliente@example.com',
            'data_nascimento' => '2000-05-15',
            'observacoes' => null,
        ]);
    }

    private function prepararCatalogo(): void
    {
        $this->servico = ItemCatalogo::create([
            'nome' => 'Corte degradê',
            'descricao' => 'Serviço fictício.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);

        $this->produto = ItemCatalogo::create([
            'nome' => 'Pomada modeladora',
            'descricao' => 'Produto fictício.',
            'tipo' => 'produto',
            'categoria' => 'Finalizadores',
            'preco' => '45.90',
            'status' => 'ativo',
            'estoque' => 25,
            'duracao_minutos' => null,
        ]);
    }

    /**
     * Cria um atendimento com produtos e serviços.
     */
    private function agendar(): Agendamento
    {
        return $this->service->criar([
            'cliente_id' => $this->cliente->id,
            'barbeiro_id' => $this->barbeiro->id,
            'inicio' => now('UTC')->addDay()->toIso8601String(),
            'itens' => [
                [
                    'item_catalogo_id' => $this->servico->id,
                    'quantidade' => 1,
                ],
                [
                    'item_catalogo_id' => $this->produto->id,
                    'quantidade' => 2,
                ],
            ],
        ]);
    }

    /**
     * Impede a exclusão de um cliente com histórico.
     */
    public function test_impedir_exclusao_cliente_vinculado(): void
    {
        $agendamento = $this->agendar();

        $this->deleteJson("/api/clientes/{$this->cliente->id}")
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Não é possível excluir um cliente vinculado a agendamentos.'
            );

        $this->assertDatabaseHas('clientes', [
            'id' => $this->cliente->id,
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'cliente_id' => $this->cliente->id,
        ]);
    }

    /**
     * Impede a exclusão de um produto com histórico.
     */
    public function test_impedir_exclusao_produto_vinculado(): void
    {
        $this->agendar();

        $this->deleteJson("/api/catalogo/{$this->produto->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->produto->id,
            'estoque' => 23,
        ]);

        $this->assertDatabaseHas('agendamento_itens', [
            'item_catalogo_id' => $this->produto->id,
        ]);
    }

    /**
     * Impede a exclusão de um serviço com histórico.
     */
    public function test_impedir_exclusao_servico_vinculado(): void
    {
        $this->agendar();

        $this->deleteJson("/api/catalogo/{$this->servico->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->servico->id,
        ]);

        $this->assertDatabaseHas('agendamento_itens', [
            'item_catalogo_id' => $this->servico->id,
        ]);
    }

    /**
     * Impede transformar um produto vinculado em serviço.
     */
    public function test_impedir_conversao_produto_em_servico(): void
    {
        $this->agendar();

        $this->patchJson("/api/catalogo/{$this->produto->id}", [
            'tipo' => 'servico',
            'estoque' => null,
            'duracao_minutos' => 30,
        ])->assertStatus(409);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->produto->id,
            'tipo' => 'produto',
            'estoque' => 23,
            'duracao_minutos' => null,
        ]);
    }

    /**
     * Impede transformar um serviço vinculado em produto.
     */
    public function test_impedir_conversao_servico_em_produto(): void
    {
        $this->agendar();

        $this->patchJson("/api/catalogo/{$this->servico->id}", [
            'tipo' => 'produto',
            'estoque' => 10,
            'duracao_minutos' => null,
        ])->assertStatus(409);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->servico->id,
            'tipo' => 'servico',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);
    }

    /**
     * Permite alterar preços sem modificar o histórico.
     */
    public function test_preservar_historico_ao_alterar_preco(): void
    {
        $agendamento = $this->agendar();

        $this->patchJson("/api/catalogo/{$this->produto->id}", [
            'preco' => '60.00',
        ])->assertOk();

        $this->assertSame(
            '60.00',
            $this->produto->refresh()->preco
        );

        $this->assertDatabaseHas('agendamento_itens', [
            'agendamento_id' => $agendamento->id,
            'item_catalogo_id' => $this->produto->id,
            'preco_unitario' => '45.90',
            'subtotal' => '91.80',
        ]);

        $this->assertSame(
            '131.80',
            $agendamento->refresh()->valor_total
        );
    }

    /**
     * Permite devolver estoque de produtos desativados.
     */
    public function test_devolver_estoque_de_produto_inativo(): void
    {
        $agendamento = $this->agendar();

        $this->patchJson("/api/catalogo/{$this->produto->id}", [
            'status' => 'inativo',
        ])->assertOk();

        $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->produto->id,
            'status' => 'inativo',
            'estoque' => 25,
        ]);

        $this->assertTrue(
            $agendamento->refresh()->isCancelado()
        );
    }

    /**
     * Simula uma atualização com dados carregados
     * antes de uma reserva de estoque.
     */
    public function test_preservar_estoque_em_patch_desatualizado(): void
    {
        $itemAntigo = $this->produto->fresh();

        $request = $this->prepararPatch($itemAntigo);

        $this->assertEquals(
            25,
            $request->validated()['estoque']
        );

        $this->agendar();

        $this->assertSame(
            23,
            $this->produto->refresh()->estoque
        );

        $response = app(CatalogoController::class)
            ->update($request, $itemAntigo);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $this->produto->id,
            'nome' => 'Pomada atualizada',
            'estoque' => 23,
        ]);
    }

    /**
     * Prepara um Form Request antes da reserva de estoque.
     */
    private function prepararPatch(
        ItemCatalogo $item
    ): UpdateItemCatalogoRequest {
        $request = UpdateItemCatalogoRequest::create(
            "/api/catalogo/{$item->id}",
            'PATCH',
            ['nome' => 'Pomada atualizada']
        );

        $route = new Route(
            ['PATCH'],
            'api/catalogo/{item}',
            static fn () => null
        );

        $route->bind($request);
        $route->setParameter('item', $item);

        $request->setRouteResolver(
            static fn () => $route
        );

        $request->setContainer($this->app);
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request;
    }
}