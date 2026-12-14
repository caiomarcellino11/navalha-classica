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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AgendamentoServiceTest extends TestCase
{
    use RefreshDatabase;

    private AgendamentoService $service;
    private Cliente $cliente;
    private User $barbeiro;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;
    private CarbonImmutable $inicio;

    /**
     * Prepara os dados fictícios no banco isolado.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AgendamentoService::class);

        $this->inicio = CarbonImmutable::now('America/Sao_Paulo')
            ->addDay()
            ->setTime(14, 0);

        $this->prepararCliente();
        $this->prepararBarbeiro();
        $this->prepararCatalogo();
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

    private function prepararBarbeiro(): void
    {
        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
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
     * Retorna os dados válidos de um agendamento.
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
     * Verifica a rejeição de uma regra de negócio.
     */
    private function verificarRejeicao(
        array $dados,
        string $campo
    ): void {
        try {
            $this->service->criar($dados);

            $this->fail(
                'O agendamento deveria ter sido rejeitado.'
            );
        } catch (ValidationException $e) {
            $this->assertArrayHasKey(
                $campo,
                $e->errors()
            );
        }
    }

    /**
     * Garante que nenhuma operação inválida persistiu dados.
     */
    private function verificarBancoPreservado(): void
    {
        $this->assertDatabaseCount('agendamentos', 0);
        $this->assertDatabaseCount('agendamento_itens', 0);

        $this->assertSame(
            25,
            $this->produto->refresh()->estoque
        );
    }

    /**
     * Verifica os cálculos e a reserva de estoque.
     */
    public function test_criar_agendamento_com_calculos(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        )->refresh()->load('itens');

        $this->assertSame('131.80', $agendamento->valor_total);
        $this->assertSame(45, $agendamento->duracaoTotal());
        $this->assertSame('pendente', $agendamento->status);
        $this->assertCount(2, $agendamento->itens);

        $this->assertSame(
            $this->inicio->utc()->toIso8601String(),
            $agendamento->inicio->utc()->toIso8601String()
        );

        $this->assertSame(
            $this->inicio->addMinutes(45)->utc()->toIso8601String(),
            $agendamento->fim->utc()->toIso8601String()
        );

        $this->assertSame(
            23,
            $this->produto->refresh()->estoque
        );

        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);

        $this->assertDatabaseHas('agendamento_itens', [
            'agendamento_id' => $agendamento->id,
            'item_catalogo_id' => $this->produto->id,
            'quantidade' => 2,
            'subtotal' => '91.80',
        ]);
    }

    /**
     * Preserva os valores originais do atendimento.
     */
    public function test_preservar_historico_do_catalogo(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->servico->update([
            'nome' => 'Novo corte',
            'preco' => '60.00',
            'duracao_minutos' => 90,
        ]);

        $item = $agendamento->itens()
            ->where('item_catalogo_id', $this->servico->id)
            ->firstOrFail();

        $this->assertSame('Corte degradê', $item->nome_item);
        $this->assertSame('40.00', $item->preco_unitario);
        $this->assertSame(45, $item->duracao_minutos);

        $this->assertSame(
            '131.80',
            $agendamento->refresh()->valor_total
        );

        $this->assertSame(45, $agendamento->duracaoTotal());
    }

    /**
     * Impede agendamentos contendo somente produtos.
     */
    public function test_rejeitar_agendamento_sem_servico(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'] = [
            [
                'item_catalogo_id' => $this->produto->id,
                'quantidade' => 1,
            ],
        ];

        $this->verificarRejeicao($dados, 'itens');
        $this->verificarBancoPreservado();
    }

    /**
     * Impede reservas superiores ao estoque.
     */
    public function test_rejeitar_estoque_insuficiente(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'][1]['quantidade'] = 26;

        $this->verificarRejeicao(
            $dados,
            'itens.1.quantidade'
        );

        $this->verificarBancoPreservado();
    }

    /**
     * Impede a utilização de itens inativos.
     */
    public function test_rejeitar_item_inativo(): void
    {
        $this->servico->update([
            'status' => 'inativo',
        ]);

        $this->verificarRejeicao(
            $this->dadosAgendamento(),
            'itens.0.item_catalogo_id'
        );

        $this->verificarBancoPreservado();
    }

    /**
     * Impede horários retroativos.
     */
    public function test_rejeitar_horario_retroativo(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['inicio'] = now('UTC')
            ->subHour()
            ->toIso8601String();

        $this->verificarRejeicao($dados, 'inicio');
        $this->verificarBancoPreservado();
    }

    /**
     * Impede a seleção de um profissional inválido.
     */
    public function test_rejeitar_usuario_que_nao_e_barbeiro(): void
    {
        $administrador = User::factory()->create([
            'role' => 'admin',
        ]);

        $dados = $this->dadosAgendamento();
        $dados['barbeiro_id'] = $administrador->id;

        $this->verificarRejeicao($dados, 'barbeiro_id');
        $this->verificarBancoPreservado();
    }

    /**
     * Impede a sobreposição de horários.
     */
    public function test_rejeitar_conflito_de_horario(): void
    {
        $this->service->criar($this->dadosAgendamento());

        $dados = $this->dadosAgendamento();

        $dados['inicio'] = $this->inicio
            ->addMinutes(30)
            ->format('Y-m-d\TH:i:sP');

        $this->verificarRejeicao($dados, 'inicio');

        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);

        $this->assertSame(
            23,
            $this->produto->refresh()->estoque
        );
    }

    /**
     * Permite atendimentos consecutivos.
     */
    public function test_permitir_horarios_consecutivos(): void
    {
        $primeiro = $this->service->criar(
            $this->dadosAgendamento()
        );

        $dados = $this->dadosAgendamento();

        $dados['inicio'] = $this->inicio
            ->addMinutes(45)
            ->format('Y-m-d\TH:i:sP');

        $segundo = $this->service->criar($dados);

        $this->assertTrue(
            $primeiro->fim->equalTo($segundo->inicio)
        );

        $this->assertDatabaseCount('agendamentos', 2);
        $this->assertDatabaseCount('agendamento_itens', 4);

        $this->assertSame(
            21,
            $this->produto->refresh()->estoque
        );
    }

    /**
     * Permite horários iguais para profissionais diferentes.
     */
    public function test_permitir_horario_com_outro_barbeiro(): void
    {
        $this->service->criar($this->dadosAgendamento());

        $outroBarbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $dados = $this->dadosAgendamento();
        $dados['barbeiro_id'] = $outroBarbeiro->id;

        $agendamento = $this->service->criar($dados);

        $this->assertEquals(
            $outroBarbeiro->id,
            $agendamento->barbeiro_id
        );

        $this->assertDatabaseCount('agendamentos', 2);
        $this->assertDatabaseCount('agendamento_itens', 4);

        $this->assertSame(
            21,
            $this->produto->refresh()->estoque
        );
    }

    /**
     * Verifica a rejeição de uma transição de status.
     */
    private function verificarRejeicaoStatus(
        Agendamento $agendamento,
        string $status
    ): void {
        try {
            $this->service->alterarStatus(
                $agendamento->id,
                $status
            );

            $this->fail('A alteração deveria ter sido rejeitada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }

    /**
     * Confirma um agendamento sem alterar o estoque.
     */
    public function test_confirmar_agendamento(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $resultado = $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CONFIRMADO
        );

        $this->assertTrue($resultado->isConfirmado());
        $this->assertTrue($resultado->ocupaHorario());
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Cancela um agendamento pendente e devolve o estoque.
     */
    public function test_cancelar_agendamento_pendente(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $resultado = $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        $this->assertTrue($resultado->isCancelado());
        $this->assertTrue($resultado->isFinalizado());
        $this->assertFalse($resultado->ocupaHorario());
        $this->assertSame(25, $this->produto->refresh()->estoque);

        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);
    }

    /**
     * Cancela um agendamento previamente confirmado.
     */
    public function test_cancelar_agendamento_confirmado(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CONFIRMADO
        );

        $resultado = $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        $this->assertTrue($resultado->isCancelado());
        $this->assertSame(25, $this->produto->refresh()->estoque);
    }

    /**
     * Impede cancelamentos duplicados e reabertura.
     */
    public function test_impedir_cancelamento_duplicado(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        $this->verificarRejeicaoStatus(
            $agendamento,
            Agendamento::STATUS_CANCELADO
        );

        $this->verificarRejeicaoStatus(
            $agendamento,
            Agendamento::STATUS_CONFIRMADO
        );

        $this->assertTrue($agendamento->refresh()->isCancelado());
        $this->assertSame(25, $this->produto->refresh()->estoque);
    }

    /**
     * Impede concluir um agendamento pendente.
     */
    public function test_impedir_conclusao_de_pendente(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->verificarRejeicaoStatus(
            $agendamento,
            Agendamento::STATUS_CONCLUIDO
        );

        $this->assertTrue($agendamento->refresh()->isPendente());
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Impede a conclusão antecipada do atendimento.
     */
    public function test_impedir_conclusao_antecipada(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CONFIRMADO
        );

        $this->verificarRejeicaoStatus(
            $agendamento,
            Agendamento::STATUS_CONCLUIDO
        );

        $this->assertTrue($agendamento->refresh()->isConfirmado());
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }

    /**
     * Conclui o atendimento sem devolver os produtos.
     */
    public function test_concluir_agendamento_confirmado(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->service->alterarStatus(
            $agendamento->id,
            Agendamento::STATUS_CONFIRMADO
        );

        $this->travelTo($agendamento->fim->addMinute());

        try {
            $resultado = $this->service->alterarStatus(
                $agendamento->id,
                Agendamento::STATUS_CONCLUIDO
            );

            $this->assertTrue($resultado->isConcluido());
            $this->assertTrue($resultado->isFinalizado());
            $this->assertFalse($resultado->ocupaHorario());

            $this->verificarRejeicaoStatus(
                $agendamento,
                Agendamento::STATUS_CANCELADO
            );

            $this->assertTrue($agendamento->refresh()->isConcluido());
            $this->assertSame(23, $this->produto->refresh()->estoque);
        } finally {
            $this->travelBack();
        }
    }

    /**
     * Impede que a devolução exceda a capacidade do estoque.
     */
    public function test_impedir_estouro_de_estoque(): void
    {
        $agendamento = $this->service->criar(
            $this->dadosAgendamento()
        );

        $this->produto->update([
            'estoque' => 2147483647,
        ]);

        $this->verificarRejeicaoStatus(
            $agendamento,
            Agendamento::STATUS_CANCELADO
        );

        $this->assertTrue($agendamento->refresh()->isPendente());

        $this->assertSame(
            2147483647,
            $this->produto->refresh()->estoque
        );
    }
}
