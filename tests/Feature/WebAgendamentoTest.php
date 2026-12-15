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

class WebAgendamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->travelTo(
            CarbonImmutable::parse(
                '2026-12-14 15:00:00',
                'UTC'
            )
        );
    }

    /**
     * Autentica um administrador.
     */
    private function autenticarAdmin(): void
    {
        $this->actingAs(
            User::factory()->admin()->create(),
            'web'
        );
    }

    /**
     * Cria os dados necessários para um atendimento.
     */
    private function dadosAgendamento(): array
    {
        $cliente = Cliente::factory()->create();

        $barbeiro = User::factory()->barbeiro()->create();

        $servico = ItemCatalogo::create([
            'nome' => 'Corte Masculino',
            'descricao' => 'Corte clássico.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);

        $produto = ItemCatalogo::create([
            'nome' => 'Pomada Modeladora',
            'descricao' => 'Produto para finalização.',
            'tipo' => 'produto',
            'categoria' => 'Finalização',
            'preco' => '39.90',
            'status' => 'ativo',
            'estoque' => 30,
            'duracao_minutos' => null,
        ]);

        return [
            'cliente_id' => $cliente->id,
            'barbeiro_id' => $barbeiro->id,
            'inicio_local' => '2026-12-15T14:30',
            'observacoes' => 'Atendimento de teste.',
            'itens' => [
                [
                    'item_catalogo_id' => $servico->id,
                    'quantidade' => 1,
                ],
                [
                    'item_catalogo_id' => $produto->id,
                    'quantidade' => 2,
                ],
            ],
        ];
    }

    /**
     * Registra um atendimento pela interface Web.
     */
    private function cadastrar(array $dados): Agendamento
    {
        $resposta = $this->post(
            route('web.agendamentos.store'),
            $dados
        );

        $resposta
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $agendamento = Agendamento::query()
            ->orderByDesc('id')
            ->firstOrFail();

        $resposta->assertRedirect(
            route('web.agendamentos.show', $agendamento)
        );

        return $agendamento;
    }

    /**
     * Verifica a listagem de atendimentos.
     */
    public function test_listar_agendamentos(): void
    {
        $this->autenticarAdmin();

        $agendamento = Agendamento::factory()->create();

        $this->get(route('web.agendamentos.index'))
            ->assertOk()
            ->assertViewIs('web.agendamentos.index')
            ->assertSee($agendamento->cliente->nome)
            ->assertSee($agendamento->barbeiro->name);
    }

    /**
     * Verifica filtros de período e ordenação.
     */
    public function test_filtrar_agendamentos(): void
    {
        $this->autenticarAdmin();

        $primeiro = Agendamento::factory()->create([
            'inicio' => '2026-12-15 03:30:00',
            'fim' => '2026-12-15 04:15:00',
            'status' => 'confirmado',
        ]);

        $segundo = Agendamento::factory()->create([
            'inicio' => '2026-12-15 14:00:00',
            'fim' => '2026-12-15 14:45:00',
            'status' => 'confirmado',
        ]);

        // Ainda pertence ao dia 14 no horário de Brasília.
        Agendamento::factory()->create([
            'inicio' => '2026-12-15 02:30:00',
            'fim' => '2026-12-15 03:15:00',
            'status' => 'confirmado',
        ]);

        $this->get(route('web.agendamentos.index', [
            'data_inicio' => '2026-12-15',
            'data_fim' => '2026-12-15',
            'status' => 'confirmado',
            'ordenar_horario' => 'desc',
        ]))
            ->assertOk()
            ->assertViewHas(
                'agendamentos',
                fn ($agenda) => $agenda
                    ->getCollection()
                    ->modelKeys() === [
                        $segundo->id,
                        $primeiro->id,
                    ]
            );
    }

    /**
     * Verifica a paginação dos atendimentos.
     */
    public function test_paginar_agendamentos(): void
    {
        $this->autenticarAdmin();

        Agendamento::factory()->count(20)->create();

        $this->get(route('web.agendamentos.index'))
            ->assertOk()
            ->assertViewHas(
                'agendamentos',
                fn ($agenda) =>
                    $agenda->total() === 20
                    && $agenda->count() === 15
                    && $agenda->lastPage() === 2
            );
    }

    /**
     * Aceita os filtros opcionais vazios.
     */
    public function test_aceitar_filtros_vazios(): void
    {
        $this->autenticarAdmin();

        $url = route('web.agendamentos.index')
            . '?cliente_id=&barbeiro_id=&status='
            . '&data_inicio=&data_fim=&ordenar_horario=';

        $this->get($url)->assertOk();
    }

    /**
     * Rejeita filtros inválidos.
     */
    public function test_rejeitar_filtros_invalidos(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.agendamentos.index', [
            'status' => 'invalido',
            'page' => 0,
            'data_inicio' => '2026-12-20',
            'data_fim' => '2026-12-15',
        ]))
            ->assertRedirect(
                route('web.agendamentos.index')
            )
            ->assertSessionHasErrors([
                'status',
                'page',
                'data_fim',
            ]);
    }

    /**
     * Verifica o formulário e os itens disponíveis.
     */
    public function test_exibir_formulario_de_cadastro(): void
    {
        $this->autenticarAdmin();

        $this->dadosAgendamento();

        ItemCatalogo::factory()->create([
            'nome' => 'Produto Sem Estoque',
            'tipo' => 'produto',
            'status' => 'ativo',
            'estoque' => 0,
            'duracao_minutos' => null,
        ]);

        ItemCatalogo::factory()->create([
            'nome' => 'Servico Inativo',
            'tipo' => 'servico',
            'status' => 'inativo',
            'estoque' => null,
            'duracao_minutos' => 30,
        ]);

        $this->get(route('web.agendamentos.create'))
            ->assertOk()
            ->assertViewIs('web.agendamentos.create')
            ->assertSee('Cadastrar agendamento')
            ->assertSee('Corte Masculino')
            ->assertSee('Pomada Modeladora')
            ->assertDontSee('Produto Sem Estoque')
            ->assertDontSee('Servico Inativo')
            ->assertSee('name="_token"', false);
    }

    /**
     * Verifica cadastro, cálculos e conversão de horário.
     */
    public function test_cadastrar_agendamento(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $agendamento = $this->cadastrar($dados);

        $this->assertSame(
            '119.80',
            $agendamento->valor_total
        );

        $this->assertSame(
            45,
            $agendamento->duracaoTotal()
        );

        $this->assertSame(
            '2026-12-15 17:30:00',
            $agendamento->inicio->utc()
                ->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-15 18:15:00',
            $agendamento->fim->utc()
                ->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            Agendamento::STATUS_PENDENTE,
            $agendamento->status
        );

        $this->assertCount(2, $agendamento->itens);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $dados['itens'][1]['item_catalogo_id'],
            'estoque' => 28,
        ]);

        $this->get(
            route('web.agendamentos.show', $agendamento)
        )
            ->assertOk()
            ->assertSee('Corte Masculino')
            ->assertSee('Pomada Modeladora')
            ->assertSee('119,80');
    }

    /**
     * Rejeita horários retroativos.
     */
    public function test_rejeitar_horario_retroativo(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['inicio_local'] = '2026-12-14T11:00';

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors('inicio');

        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Rejeita datas inexistentes.
     */
    public function test_rejeitar_data_invalida(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['inicio_local'] = '2027-02-30T14:30';

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors('inicio_local');

        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Impede sobreposição de horários.
     */
    public function test_impedir_conflito_de_horario(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $this->cadastrar($dados);

        $dados['inicio_local'] = '2026-12-15T14:45';

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors('inicio');

        $this->assertDatabaseCount('agendamentos', 1);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $dados['itens'][1]['item_catalogo_id'],
            'estoque' => 28,
        ]);
    }

    /**
     * Rejeita quantidade superior ao estoque.
     */
    public function test_rejeitar_estoque_insuficiente(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['itens'][1]['quantidade'] = 31;

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors(
                'itens.1.quantidade'
            );

        $this->assertDatabaseCount('agendamentos', 0);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $dados['itens'][1]['item_catalogo_id'],
            'estoque' => 30,
        ]);
    }

    /**
     * Exige pelo menos um serviço.
     */
    public function test_rejeitar_agendamento_sem_servico(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['itens'] = [$dados['itens'][1]];

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors('itens');

        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Impede a repetição do mesmo item.
     */
    public function test_rejeitar_itens_duplicados(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['itens'][] = $dados['itens'][0];

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors(
                'itens.2.item_catalogo_id'
            );

        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Impede manipulação de campos controlados pelo servidor.
     */
    public function test_rejeitar_manipulacao_de_valores(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $dados['valor_total'] = '0.01';
        $dados['status'] = 'concluido';
        $dados['fim'] = '2026-12-15T14:31:00-03:00';

        $this->from(route('web.agendamentos.create'))
            ->post(
                route('web.agendamentos.store'),
                $dados
            )
            ->assertSessionHasErrors([
                'valor_total',
                'status',
                'fim',
            ]);

        $this->assertDatabaseCount('agendamentos', 0);
    }

    /**
     * Permite confirmar um atendimento pendente.
     */
    public function test_confirmar_agendamento(): void
    {
        $this->autenticarAdmin();

        $agendamento = $this->cadastrar(
            $this->dadosAgendamento()
        );

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'confirmado']
        )
            ->assertRedirect(
                route('web.agendamentos.show', $agendamento)
            )
            ->assertSessionHas('success');

        $this->assertSame(
            'confirmado',
            $agendamento->refresh()->status
        );
    }

    /**
     * Permite concluir um atendimento após o término.
     */
    public function test_concluir_agendamento(): void
    {
        $this->autenticarAdmin();

        $agendamento = $this->cadastrar(
            $this->dadosAgendamento()
        );

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'confirmado']
        )->assertSessionHas('success');

        $this->travelTo(
            CarbonImmutable::parse(
                '2026-12-15 19:00:00',
                'UTC'
            )
        );

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'concluido']
        )->assertSessionHas('success');

        $this->assertSame(
            'concluido',
            $agendamento->refresh()->status
        );
    }

    /**
     * Impede conclusão antes do horário de término.
     */
    public function test_impedir_conclusao_antecipada(): void
    {
        $this->autenticarAdmin();

        $agendamento = $this->cadastrar(
            $this->dadosAgendamento()
        );

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'confirmado']
        )->assertSessionHas('success');

        $this->from(
            route('web.agendamentos.show', $agendamento)
        )->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'concluido']
        )->assertSessionHasErrors('status');

        $this->assertSame(
            'confirmado',
            $agendamento->refresh()->status
        );
    }

    /**
     * Cancela o atendimento e devolve o estoque uma única vez.
     */
    public function test_cancelar_agendamento(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosAgendamento();

        $agendamento = $this->cadastrar($dados);

        $produtoId = $dados['itens'][1]['item_catalogo_id'];

        $this->delete(
            route('web.agendamentos.destroy', $agendamento)
        )
            ->assertRedirect(
                route('web.agendamentos.show', $agendamento)
            )
            ->assertSessionHas('success');

        $this->assertSame(
            'cancelado',
            $agendamento->refresh()->status
        );

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $produtoId,
            'estoque' => 30,
        ]);

        $this->assertCount(
            2,
            $agendamento->itens
        );

        $this->from(
            route('web.agendamentos.show', $agendamento)
        )->delete(
            route('web.agendamentos.destroy', $agendamento)
        )->assertSessionHasErrors('status');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $produtoId,
            'estoque' => 30,
        ]);
    }

    /**
     * Restringe barbeiros aos próprios atendimentos.
     */
    public function test_barbeiro_visualizar_apenas_proprios(): void
    {
        $barbeiro = User::factory()->barbeiro()->create();

        $outro = User::factory()->barbeiro()->create();

        $proprio = Agendamento::factory()->create([
            'barbeiro_id' => $barbeiro->id,
        ]);

        $alheio = Agendamento::factory()->create([
            'barbeiro_id' => $outro->id,
        ]);

        $this->actingAs($barbeiro, 'web');

        $this->get(route('web.agendamentos.index'))
            ->assertOk()
            ->assertViewHas(
                'agendamentos',
                fn ($agenda) => $agenda
                    ->getCollection()
                    ->modelKeys() === [$proprio->id]
            )
            ->assertViewHas(
                'clientes',
                fn ($clientes) => $clientes->isEmpty()
            )
            ->assertViewHas(
                'barbeiros',
                fn ($barbeiros) => $barbeiros->isEmpty()
            );

        $this->get(route('web.agendamentos.show', $proprio))
            ->assertOk()
            ->assertDontSee('Gerenciar atendimento');

        $this->get(route('web.agendamentos.show', $alheio))
            ->assertNotFound();

        // Impede contornar o isolamento pelo filtro.
        $this->get(route('web.agendamentos.index', [
            'barbeiro_id' => $outro->id,
        ]))
            ->assertOk()
            ->assertViewHas(
                'agendamentos',
                fn ($agenda) => $agenda->total() === 0
            );
    }

    /**
     * Impede barbeiros de realizar operações administrativas.
     */
    public function test_bloquear_gerenciamento_por_barbeiro(): void
    {
        $barbeiro = User::factory()->barbeiro()->create();

        $agendamento = Agendamento::factory()->create([
            'barbeiro_id' => $barbeiro->id,
            'status' => 'pendente',
        ]);

        $this->actingAs($barbeiro, 'web');

        $this->get(route('web.agendamentos.create'))
            ->assertForbidden();

        $this->post(
            route('web.agendamentos.store'),
            $this->dadosAgendamento()
        )->assertForbidden();

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'confirmado']
        )->assertForbidden();

        $this->delete(
            route('web.agendamentos.destroy', $agendamento)
        )->assertForbidden();

        $this->assertSame(
            'pendente',
            $agendamento->refresh()->status
        );

        $this->assertDatabaseCount('agendamentos', 1);
    }

    /**
     * Permite gerenciamento pelo recepcionista.
     */
    public function test_recepcionista_gerenciar_agendamentos(): void
    {
        $usuario = User::factory()->recepcionista()->create();

        $this->actingAs($usuario, 'web');

        $this->get(route('web.agendamentos.create'))
            ->assertOk();

        $agendamento = $this->cadastrar(
            $this->dadosAgendamento()
        );

        $this->patch(
            route('web.agendamentos.status', $agendamento),
            ['status' => 'confirmado']
        )->assertSessionHas('success');

        $this->assertSame(
            'confirmado',
            $agendamento->refresh()->status
        );

        $this->delete(
            route('web.agendamentos.destroy', $agendamento)
        )->assertSessionHas('success');

        $this->assertSame(
            'cancelado',
            $agendamento->refresh()->status
        );
    }

    /**
     * Impede visitantes de consultar a agenda.
     */
    public function test_bloquear_visitante(): void
    {
        $this->get(route('web.agendamentos.index'))
            ->assertRedirect(route('web.login'));

        $this->get(route('web.agendamentos.create'))
            ->assertRedirect(route('web.login'));
    }
}