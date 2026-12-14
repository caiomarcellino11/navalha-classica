<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendamentoCrudTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;
    private User $barbeiro;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;
    private CarbonImmutable $inicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inicio = CarbonImmutable::now('America/Sao_Paulo')
            ->addHours(2)
            ->startOfMinute();

        $this->prepararAutenticacao();
        $this->prepararCliente();
        $this->prepararCatalogo();
    }

    /**
     * Prepara um administrador com token real do Sanctum.
     */
    private function prepararAutenticacao(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $token = $admin->createToken('teste-agendamento')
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
     * Retorna os dados válidos para cadastro.
     */
    private function dadosAgendamento(): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'barbeiro_id' => $this->barbeiro->id,
            'inicio' => $this->inicio->format('Y-m-d\TH:i:sP'),
            'observacoes' => 'Atendimento de teste.',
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
        ];
    }

    /**
     * Cria um agendamento utilizando a própria API.
     */
    private function criarAgendamento(): int
    {
        $response = $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento()
        )->assertCreated();

        return (int) $response->json('agendamento.id');
    }

    /**
     * Verifica o cadastro completo pela API.
     */
    public function test_cadastrar_agendamento(): void
    {
        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento()
        )
            ->assertCreated()
            ->assertJsonPath(
                'message',
                'Agendamento cadastrado com sucesso.'
            )
            ->assertJsonPath('agendamento.status', 'pendente')
            ->assertJsonPath('agendamento.valor_total', '131.80')
            ->assertJsonPath('agendamento.duracao_total_minutos', 45)
            ->assertJsonPath(
                'agendamento.cliente_id',
                $this->cliente->id
            )
            ->assertJsonPath(
                'agendamento.barbeiro_id',
                $this->barbeiro->id
            )
            ->assertJsonCount(2, 'agendamento.itens');

        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Consulta um agendamento com seus relacionamentos.
     */
    public function test_consultar_agendamento(): void
    {
        $id = $this->criarAgendamento();

        $this->getJson("/api/agendamentos/{$id}")
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('cliente.nome', $this->cliente->nome)
            ->assertJsonPath('barbeiro.nome', $this->barbeiro->name)
            ->assertJsonPath('valor_total', '131.80')
            ->assertJsonPath('status', 'pendente')
            ->assertJsonCount(2, 'itens');
    }

    /**
     * Confirma um atendimento sem alterar o estoque.
     */
    public function test_confirmar_agendamento(): void
    {
        $id = $this->criarAgendamento();

        $this->patchJson("/api/agendamentos/{$id}/status", [
            'status' => 'confirmado',
        ])
            ->assertOk()
            ->assertJsonPath(
                'agendamento.status',
                'confirmado'
            );

        $this->assertDatabaseHas('agendamentos', [
            'id' => $id,
            'status' => 'confirmado',
        ]);

        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Conclui um atendimento após seu horário de término.
     */
    public function test_concluir_agendamento(): void
    {
        $id = $this->criarAgendamento();

        $this->patchJson("/api/agendamentos/{$id}/status", [
            'status' => 'confirmado',
        ])->assertOk();

        $agendamento = Agendamento::findOrFail($id);

        $this->travelTo($agendamento->fim->addMinute());

        try {
            $this->patchJson("/api/agendamentos/{$id}/status", [
                'status' => 'concluido',
            ])
                ->assertOk()
                ->assertJsonPath('agendamento.status', 'concluido');

            $this->assertTrue($agendamento->refresh()->isConcluido());
            $this->assertSame(23, $this->produto->refresh()->estoque);
        } finally {
            $this->travelBack();
        }
    }

    /**
     * Cancela o atendimento sem excluir seu histórico.
     */
    public function test_cancelar_agendamento(): void
    {
        $id = $this->criarAgendamento();

        $this->deleteJson("/api/agendamentos/{$id}")
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Agendamento cancelado com sucesso.'
            )
            ->assertJsonPath(
                'agendamento.status',
                'cancelado'
            );

        $this->assertDatabaseHas('agendamentos', [
            'id' => $id,
            'status' => 'cancelado',
        ]);

        $this->assertDatabaseCount('agendamento_itens', 2);
        $this->assertSame(25, $this->produto->refresh()->estoque);
    }

    /**
     * Impede uma segunda devolução de estoque.
     */
    public function test_impedir_cancelamento_duplicado(): void
    {
        $id = $this->criarAgendamento();

        $this->deleteJson("/api/agendamentos/{$id}")
            ->assertOk();

        $this->deleteJson("/api/agendamentos/{$id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $id,
            'status' => 'cancelado',
        ]);

        $this->assertSame(25, $this->produto->refresh()->estoque);
    }

    /**
     * Impede agendamentos sobrepostos pela API.
     */
    public function test_impedir_conflito_de_horario(): void
    {
        $this->criarAgendamento();

        $dados = $this->dadosAgendamento();

        $dados['inicio'] = $this->inicio
            ->addMinutes(15)
            ->format('Y-m-d\TH:i:sP');

        $this->postJson('/api/agendamentos', $dados)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['inicio']);

        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Retorna HTTP 404 para um registro inexistente.
     */
    public function test_consultar_agendamento_inexistente(): void
    {
        $this->getJson('/api/agendamentos/999999')
            ->assertNotFound()
            ->assertJsonPath(
                'message',
                'Recurso não encontrado.'
            );
    }
}