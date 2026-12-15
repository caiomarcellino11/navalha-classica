<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use App\Services\AgendamentoService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendamentoListagemTest extends TestCase
{
    use RefreshDatabase;

    private AgendamentoService $service;
    private Cliente $cliente;
    private Cliente $outroCliente;
    private User $barbeiro;
    private User $outroBarbeiro;
    private ItemCatalogo $servico;
    private CarbonImmutable $data;

    private Agendamento $anterior;
    private Agendamento $primeiro;
    private Agendamento $ultimo;
    private Agendamento $posterior;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AgendamentoService::class);

        $this->data = CarbonImmutable::now('America/Sao_Paulo')
            ->addDays(3)
            ->startOfDay();

        $this->prepararUsuarios();
        $this->prepararClientes();
        $this->prepararCatalogo();
        $this->prepararAgendamentos();
    }

    /**
     * Prepara usuários e autenticação real.
     */
    private function prepararUsuarios(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $this->outroBarbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $token = $admin->createToken('teste-listagem')
            ->plainTextToken;

        $this->withToken($token);
    }

    /**
     * Prepara clientes diferentes para os filtros.
     */
    private function prepararClientes(): void
    {
        $this->cliente = $this->criarCliente(1);
        $this->outroCliente = $this->criarCliente(2);
    }

    private function criarCliente(int $numero): Cliente
    {
        return Cliente::create([
            'nome' => "Cliente {$numero}",
            'telefone' => "1990000000{$numero}",
            'email' => "cliente{$numero}@example.com",
            'data_nascimento' => '2000-05-15',
            'observacoes' => null,
        ]);
    }

    /**
     * Prepara um serviço disponível.
     */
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
            'duracao_minutos' => 30,
        ]);
    }

    /**
     * Cria agendamentos em diferentes datas e horários.
     */
    private function prepararAgendamentos(): void
    {
        $this->anterior = $this->criarAgendamento(
            $this->outroCliente,
            $this->outroBarbeiro,
            $this->data->subMinute()
        );

        $this->primeiro = $this->criarAgendamento(
            $this->cliente,
            $this->barbeiro,
            $this->data
        );

        $this->ultimo = $this->criarAgendamento(
            $this->outroCliente,
            $this->barbeiro,
            $this->data->setTime(23, 59)
        );

        $this->posterior = $this->criarAgendamento(
            $this->cliente,
            $this->outroBarbeiro,
            $this->data->addDay()
        );

        $this->prepararStatus();
    }

    /**
     * Define diferentes situações de atendimento.
     */
    private function prepararStatus(): void
    {
        $this->service->alterarStatus(
            $this->primeiro->id,
            Agendamento::STATUS_CONFIRMADO
        );

        $this->service->alterarStatus(
            $this->ultimo->id,
            Agendamento::STATUS_CANCELADO
        );
    }

    /**
     * Cria um atendimento utilizando as regras do Service.
     */
    private function criarAgendamento(
        Cliente $cliente,
        User $barbeiro,
        CarbonImmutable $inicio
    ): Agendamento {
        return $this->service->criar([
            'cliente_id' => $cliente->id,
            'barbeiro_id' => $barbeiro->id,
            'inicio' => $inicio->format('Y-m-d\TH:i:sP'),
            'itens' => [
                [
                    'item_catalogo_id' => $this->servico->id,
                    'quantidade' => 1,
                ],
            ],
        ]);
    }

    /**
     * Consulta a API com os filtros informados.
     */
    private function listar(array $filtros = []): TestResponse
    {
        $url = '/api/agendamentos';

        if ($filtros !== []) {
            $url .= '?'.http_build_query($filtros);
        }

        return $this->getJson($url);
    }

    /**
     * Confirma os registros retornados e sua ordem.
     */
    private function verificarResultados(
        TestResponse $response,
        array $ids
    ): void {
        $response
            ->assertOk()
            ->assertJsonPath('total', count($ids))
            ->assertJsonCount(count($ids), 'data');

        $this->assertSame(
            $ids,
            array_column($response->json('data'), 'id')
        );
    }

    /**
     * Lista todos os agendamentos em ordem cronológica.
     */
    public function test_listar_agendamentos(): void
    {
        $this->verificarResultados($this->listar(), [
            $this->anterior->id,
            $this->primeiro->id,
            $this->ultimo->id,
            $this->posterior->id,
        ]);
    }

    /**
     * Filtra atendimentos de um cliente.
     */
    public function test_filtrar_por_cliente(): void
    {
        $response = $this->listar([
            'cliente_id' => $this->cliente->id,
        ]);

        $this->verificarResultados($response, [
            $this->primeiro->id,
            $this->posterior->id,
        ]);
    }

    /**
     * Filtra atendimentos de um barbeiro.
     */
    public function test_filtrar_por_barbeiro(): void
    {
        $response = $this->listar([
            'barbeiro_id' => $this->barbeiro->id,
        ]);

        $this->verificarResultados($response, [
            $this->primeiro->id,
            $this->ultimo->id,
        ]);
    }

    /**
     * Filtra os agendamentos confirmados.
     */
    public function test_filtrar_por_status(): void
    {
        $response = $this->listar([
            'status' => 'confirmado',
        ]);

        $this->verificarResultados($response, [
            $this->primeiro->id,
        ]);
    }

    /**
     * Considera todo o dia no horário de São Paulo.
     */
    public function test_filtrar_periodo_com_fuso_horario(): void
    {
        $data = $this->data->format('Y-m-d');

        $response = $this->listar([
            'data_inicio' => $data,
            'data_fim' => $data,
        ]);

        $this->verificarResultados($response, [
            $this->primeiro->id,
            $this->ultimo->id,
        ]);
    }

    /**
     * Filtra a partir de uma data.
     */
    public function test_filtrar_somente_data_inicio(): void
    {
        $response = $this->listar([
            'data_inicio' => $this->data->format('Y-m-d'),
        ]);

        $this->verificarResultados($response, [
            $this->primeiro->id,
            $this->ultimo->id,
            $this->posterior->id,
        ]);
    }

    /**
     * Filtra até o final de uma data.
     */
    public function test_filtrar_somente_data_fim(): void
    {
        $response = $this->listar([
            'data_fim' => $this->data->format('Y-m-d'),
        ]);

        $this->verificarResultados($response, [
            $this->anterior->id,
            $this->primeiro->id,
            $this->ultimo->id,
        ]);
    }

    /**
     * Combina diferentes filtros.
     */
    public function test_combinar_filtros(): void
    {
        $response = $this->listar([
            'cliente_id' => $this->outroCliente->id,
            'barbeiro_id' => $this->barbeiro->id,
            'status' => 'cancelado',
            'data_inicio' => $this->data->format('Y-m-d'),
            'data_fim' => $this->data->format('Y-m-d'),
        ]);

        $this->verificarResultados($response, [
            $this->ultimo->id,
        ]);
    }

    /**
     * Ordena os atendimentos do mais recente ao mais antigo.
     */
    public function test_ordenar_horario_decrescente(): void
    {
        $response = $this->listar([
            'ordenar_horario' => 'desc',
        ]);

        $this->verificarResultados($response, [
            $this->posterior->id,
            $this->ultimo->id,
            $this->primeiro->id,
            $this->anterior->id,
        ]);
    }

    /**
     * Verifica a paginação dos resultados.
     */
    public function test_paginar_agendamentos(): void
    {
        $this->listar([
            'page' => 2,
            'per_page' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('per_page', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $this->ultimo->id)
            ->assertJsonPath('data.1.id', $this->posterior->id);
    }

    /**
     * Retorna uma lista vazia quando não há correspondências.
     */
    public function test_retornar_listagem_vazia(): void
    {
        $response = $this->listar([
            'status' => 'concluido',
        ]);

        $this->verificarResultados($response, []);
    }

    /**
     * Garante ordenação consistente em horários iguais.
     */
    public function test_desempatar_ordenacao_por_id(): void
    {
        $novo = $this->criarAgendamento(
            $this->outroCliente,
            $this->barbeiro,
            $this->data->addDay()
        );

        $response = $this->listar([
            'ordenar_horario' => 'desc',
        ]);

        $this->verificarResultados($response, [
            $this->posterior->id,
            $novo->id,
            $this->ultimo->id,
            $this->primeiro->id,
            $this->anterior->id,
        ]);
    }

    /**
     * Fornece parâmetros de consulta inválidos.
     */
    public static function filtrosInvalidos(): array
    {
        return [
            'cliente inválido' => [
                ['cliente_id' => 0],
                'cliente_id',
            ],

            'barbeiro inválido' => [
                ['barbeiro_id' => -1],
                'barbeiro_id',
            ],

            'status inválido' => [
                ['status' => 'inexistente'],
                'status',
            ],

            'data inicial inválida' => [
                ['data_inicio' => '14/12/2026'],
                'data_inicio',
            ],

            'data final inválida' => [
                ['data_fim' => 'data-invalida'],
                'data_fim',
            ],

            'período invertido' => [
                [
                    'data_inicio' => '2027-01-20',
                    'data_fim' => '2027-01-10',
                ],
                'data_fim',
            ],

            'ordenação inválida' => [
                ['ordenar_horario' => 'invalido'],
                'ordenar_horario',
            ],

            'página zero' => [
                ['page' => 0],
                'page',
            ],

            'página acima do limite' => [
                ['page' => 1000001],
                'page',
            ],

            'quantidade por página zero' => [
                ['per_page' => 0],
                'per_page',
            ],

            'quantidade por página excessiva' => [
                ['per_page' => 101],
                'per_page',
            ],

            'quantidade por página fracionária' => [
                ['per_page' => 1.5],
                'per_page',
            ],
        ];
    }

    /**
     * Rejeita filtros inválidos sem alterar os registros.
     */
    #[DataProvider('filtrosInvalidos')]
    public function test_rejeitar_filtros_invalidos(
        array $filtros,
        string $campo
    ): void {
        $this->listar($filtros)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $this->assertDatabaseCount('agendamentos', 4);
        $this->assertDatabaseCount('agendamento_itens', 4);
    }
}