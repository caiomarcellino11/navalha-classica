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
use Tests\TestCase;

class AgendamentoResourceTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;
    private User $barbeiro;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;
    private Agendamento $agendamento;
    private CarbonImmutable $inicio;

    private const CAMPOS_AGENDAMENTO = [
        'id',
        'cliente_id',
        'barbeiro_id',
        'inicio',
        'fim',
        'duracao_total_minutos',
        'valor_total',
        'status',
        'observacoes',
        'cliente',
        'barbeiro',
        'itens',
        'created_at',
        'updated_at',
    ];

    private const CAMPOS_ITEM = [
        'id',
        'item_catalogo_id',
        'nome_item',
        'tipo_item',
        'quantidade',
        'preco_unitario',
        'duracao_minutos',
        'subtotal',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->inicio = CarbonImmutable::now('America/Sao_Paulo')
            ->addDay()
            ->setTime(14, 0);

        $this->prepararUsuarios();
        $this->prepararCliente();
        $this->prepararCatalogo();

        $this->agendamento = app(AgendamentoService::class)
            ->criar($this->dadosAgendamento());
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
            'name' => 'Barbeiro de teste',
            'role' => 'barbeiro',
        ]);

        $token = $admin->createToken('teste-resource')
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
            'observacoes' => 'Informação interna do cliente.',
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
     * Retorna dados válidos de agendamento.
     */
    private function dadosAgendamento(): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'barbeiro_id' => $this->barbeiro->id,
            'inicio' => $this->inicio->format('Y-m-d\TH:i:sP'),
            'observacoes' => 'Observação do atendimento.',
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
     * Consulta o agendamento pela API.
     */
    private function consultar(): TestResponse
    {
        return $this->getJson(
            "/api/agendamentos/{$this->agendamento->id}"
        )->assertOk();
    }

    /**
     * Confirma que apenas os campos permitidos são retornados.
     */
    private function verificarCampos(
        array $esperados,
        array $dados
    ): void {
        $this->assertEqualsCanonicalizing(
            $esperados,
            array_keys($dados)
        );
    }

    /**
     * Verifica a estrutura exata do agendamento.
     */
    public function test_retornar_apenas_campos_permitidos(): void
    {
        $response = $this->consultar();

        $this->verificarCampos(
            self::CAMPOS_AGENDAMENTO,
            $response->json()
        );

        $response
            ->assertJsonPath('id', $this->agendamento->id)
            ->assertJsonPath('status', 'pendente')
            ->assertJsonPath(
                'observacoes',
                'Observação do atendimento.'
            );
    }

    /**
     * Impede a exposição de dados desnecessários do cliente.
     */
    public function test_proteger_dados_do_cliente(): void
    {
        $response = $this->consultar();

        $this->verificarCampos(
            ['id', 'nome'],
            $response->json('cliente')
        );

        $response
            ->assertJsonPath('cliente.id', $this->cliente->id)
            ->assertJsonPath('cliente.nome', $this->cliente->nome)
            ->assertJsonMissingPath('cliente.email')
            ->assertJsonMissingPath('cliente.telefone')
            ->assertJsonMissingPath('cliente.data_nascimento')
            ->assertJsonMissingPath('cliente.observacoes');
    }

    /**
     * Impede a exposição de informações internas do barbeiro.
     */
    public function test_proteger_dados_do_barbeiro(): void
    {
        $response = $this->consultar();

        $this->verificarCampos(
            ['id', 'nome'],
            $response->json('barbeiro')
        );

        $response
            ->assertJsonPath('barbeiro.id', $this->barbeiro->id)
            ->assertJsonPath('barbeiro.nome', $this->barbeiro->name)
            ->assertJsonMissingPath('barbeiro.password')
            ->assertJsonMissingPath('barbeiro.email')
            ->assertJsonMissingPath('barbeiro.remember_token')
            ->assertJsonMissingPath('barbeiro.tokens')
            ->assertJsonMissingPath('barbeiro.role');
    }

    /**
     * Verifica os campos públicos dos produtos e serviços.
     */
    public function test_retornar_itens_com_estrutura_correta(): void
    {
        $response = $this->consultar();

        $response->assertJsonCount(2, 'itens');

        foreach ($response->json('itens') as $item) {
            $this->verificarCampos(
                self::CAMPOS_ITEM,
                $item
            );

            $this->assertArrayNotHasKey('estoque', $item);
            $this->assertArrayNotHasKey('agendamento_id', $item);
        }

        $itens = collect($response->json('itens'))
            ->keyBy('tipo_item');

        $this->assertSame(
            45,
            $itens['servico']['duracao_minutos']
        );

        $this->assertNull(
            $itens['produto']['duracao_minutos']
        );
    }

    /**
     * Preserva a precisão dos valores monetários.
     */
    public function test_preservar_precisao_monetaria(): void
    {
        $response = $this->consultar();

        $response
            ->assertJsonPath('valor_total', '131.80')
            ->assertJsonPath('duracao_total_minutos', 45);

        $itens = collect($response->json('itens'))
            ->keyBy('tipo_item');

        $this->assertSame(
            '40.00',
            $itens['servico']['preco_unitario']
        );

        $this->assertSame(
            '40.00',
            $itens['servico']['subtotal']
        );

        $this->assertSame(
            '45.90',
            $itens['produto']['preco_unitario']
        );

        $this->assertSame(
            '91.80',
            $itens['produto']['subtotal']
        );
    }

    /**
     * Retorna os horários em ISO 8601 e UTC.
     */
    public function test_retornar_horarios_em_utc(): void
    {
        $this->consultar()
            ->assertJsonPath(
                'inicio',
                $this->inicio->utc()->toIso8601String()
            )
            ->assertJsonPath(
                'fim',
                $this->inicio
                    ->addMinutes(45)
                    ->utc()
                    ->toIso8601String()
            );
    }

    /**
     * Preserva o histórico após alterações no catálogo.
     */
    public function test_preservar_historico_dos_itens(): void
    {
        $this->servico->update([
            'nome' => 'Novo nome do corte',
            'preco' => '80.00',
            'duracao_minutos' => 90,
        ]);

        $response = $this->consultar();

        $response
            ->assertJsonPath('valor_total', '131.80')
            ->assertJsonPath('duracao_total_minutos', 45);

        $item = collect($response->json('itens'))
            ->firstWhere('tipo_item', 'servico');

        $this->assertSame('Corte degradê', $item['nome_item']);
        $this->assertSame('40.00', $item['preco_unitario']);
        $this->assertSame(45, $item['duracao_minutos']);
    }

    /**
     * Mantém a estrutura consistente na listagem.
     */
    public function test_padronizar_resource_na_listagem(): void
    {
        $individual = $this->consultar()->json();

        $response = $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonCount(1, 'data');

        $this->verificarCampos(
            self::CAMPOS_AGENDAMENTO,
            $response->json('data.0')
        );

        $this->assertEquals(
            $individual,
            $response->json('data.0')
        );
    }

    /**
     * Mantém o Resource padronizado no cadastro.
     */
    public function test_padronizar_resource_no_cadastro(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['inicio'] = $this->inicio
            ->addHours(2)
            ->format('Y-m-d\TH:i:sP');

        $response = $this->postJson('/api/agendamentos', $dados)
            ->assertCreated()
            ->assertJsonPath('agendamento.valor_total', '131.80')
            ->assertJsonPath('agendamento.status', 'pendente');

        $this->verificarCampos(
            ['message', 'agendamento'],
            $response->json()
        );

        $this->verificarCampos(
            self::CAMPOS_AGENDAMENTO,
            $response->json('agendamento')
        );
    }

    /**
     * Mantém o Resource padronizado nas alterações de status.
     */
    public function test_padronizar_resource_nas_alteracoes(): void
    {
        $id = $this->agendamento->id;

        $confirmacao = $this->patchJson(
            "/api/agendamentos/{$id}/status",
            ['status' => 'confirmado']
        )->assertOk()
            ->assertJsonPath('agendamento.status', 'confirmado');

        $this->verificarCampos(
            self::CAMPOS_AGENDAMENTO,
            $confirmacao->json('agendamento')
        );

        $cancelamento = $this->deleteJson(
            "/api/agendamentos/{$id}"
        )->assertOk()
            ->assertJsonPath('agendamento.status', 'cancelado');

        $this->verificarCampos(
            self::CAMPOS_AGENDAMENTO,
            $cancelamento->json('agendamento')
        );

        $this->assertSame(
            25,
            $this->produto->refresh()->estoque
        );
    }
}