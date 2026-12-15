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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendamentoAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $barbeiro;
    private User $outroBarbeiro;
    private Cliente $cliente;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;
    private Agendamento $agendamento;
    private Agendamento $outroAgendamento;
    private CarbonImmutable $inicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inicio = CarbonImmutable::now('UTC')
            ->addDay()
            ->startOfHour();

        $this->prepararUsuarios();
        $this->prepararCliente();
        $this->prepararCatalogo();
        $this->prepararAgendamentos();
    }

    /**
     * Prepara dois profissionais diferentes.
     */
    private function prepararUsuarios(): void
    {
        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $this->outroBarbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);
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
     * Prepara um atendimento para cada barbeiro.
     */
    private function prepararAgendamentos(): void
    {
        $service = app(AgendamentoService::class);

        $this->agendamento = $service->criar(
            $this->dadosAgendamento($this->barbeiro)
        );

        $this->outroAgendamento = $service->criar(
            $this->dadosAgendamento($this->outroBarbeiro)
        );
    }

    /**
     * Autentica utilizando um token real do Sanctum.
     */
    private function autenticar(User $usuario): void
    {
        $this->app['auth']->forgetGuards();

        $token = $usuario->createToken(
            'teste-autorizacao'
        )->plainTextToken;

        $this->withToken($token);
    }

    /**
     * Retorna dados válidos de cadastro.
     */
    private function dadosAgendamento(
        User $barbeiro
    ): array {
        return [
            'cliente_id' => $this->cliente->id,
            'barbeiro_id' => $barbeiro->id,
            'inicio' => $this->inicio->format('Y-m-d\TH:i:sP'),
            'itens' => [
                [
                    'item_catalogo_id' => $this->servico->id,
                    'quantidade' => 1,
                ],
                [
                    'item_catalogo_id' => $this->produto->id,
                    'quantidade' => 1,
                ],
            ],
        ];
    }

    /**
     * Prepara uma requisição para um novo horário.
     */
    private function dadosNovoAgendamento(): array
    {
        $dados = $this->dadosAgendamento($this->barbeiro);

        $dados['inicio'] = $this->inicio
            ->addHour()
            ->format('Y-m-d\TH:i:sP');

        return $dados;
    }

    /**
     * Garante que operações proibidas não alteraram o banco.
     */
    private function verificarBancoPreservado(): void
    {
        $this->assertDatabaseCount('agendamentos', 2);
        $this->assertDatabaseCount('agendamento_itens', 4);

        $this->assertTrue(
            $this->agendamento->refresh()->isPendente()
        );

        $this->assertTrue(
            $this->outroAgendamento->refresh()->isPendente()
        );

        $this->assertSame(
            23,
            $this->produto->refresh()->estoque
        );
    }

    /**
     * Retorna os endpoints protegidos.
     */
    public static function operacoesProtegidas(): array
    {
        return [
            'listagem' => ['GET', ''],
            'cadastro' => ['POST', ''],
            'consulta' => ['GET', '/{id}'],
            'status' => ['PATCH', '/{id}/status'],
            'cancelamento' => ['DELETE', '/{id}'],
        ];
    }

    /**
     * Impede acesso sem autenticação.
     */
    #[DataProvider('operacoesProtegidas')]
    public function test_bloquear_usuario_nao_autenticado(
        string $metodo,
        string $sufixo
    ): void {
        $url = $this->montarUrl($sufixo);

        $this->json(
            $metodo,
            $url,
            $this->dadosOperacao($metodo)
        )->assertUnauthorized();

        $this->verificarBancoPreservado();
    }

    /**
     * Monta o endereço do endpoint.
     */
    private function montarUrl(string $sufixo): string
    {
        return '/api/agendamentos'.str_replace(
            '{id}',
            (string) $this->agendamento->id,
            $sufixo
        );
    }

    /**
     * Retorna os dados conforme a operação.
     */
    private function dadosOperacao(string $metodo): array
    {
        return match ($metodo) {
            'POST' => $this->dadosNovoAgendamento(),
            'PATCH' => ['status' => 'confirmado'],
            default => [],
        };
    }

    /**
     * Define operações proibidas para barbeiros.
     */
    public static function operacoesAdministrativas(): array
    {
        return [
            'cadastro' => ['POST', ''],
            'alteração de status' => ['PATCH', '/{id}/status'],
            'cancelamento' => ['DELETE', '/{id}'],
        ];
    }

    /**
     * Impede alterações por usuários barbeiros.
     */
    #[DataProvider('operacoesAdministrativas')]
    public function test_bloquear_operacoes_administrativas(
        string $metodo,
        string $sufixo
    ): void {
        $this->autenticar($this->barbeiro);

        $this->json(
            $metodo,
            $this->montarUrl($sufixo),
            $this->dadosOperacao($metodo)
        )->assertForbidden();

        $this->verificarBancoPreservado();
    }

    /**
     * Permite consultar um atendimento próprio.
     */
    public function test_barbeiro_consultar_proprio_agendamento(): void
    {
        $this->autenticar($this->barbeiro);

        $this->getJson(
            "/api/agendamentos/{$this->agendamento->id}"
        )
            ->assertOk()
            ->assertJsonPath('id', $this->agendamento->id)
            ->assertJsonPath('barbeiro_id', $this->barbeiro->id);
    }

    /**
     * Impede a consulta de atendimentos de terceiros.
     */
    public function test_barbeiro_nao_consultar_agendamento_alheio(): void
    {
        $this->autenticar($this->barbeiro);

        $this->getJson(
            "/api/agendamentos/{$this->outroAgendamento->id}"
        )
            ->assertNotFound()
            ->assertJsonPath(
                'message',
                'Recurso não encontrado.'
            );
    }

    /**
     * Restringe a listagem aos próprios atendimentos.
     */
    public function test_barbeiro_listar_somente_proprios(): void
    {
        $this->autenticar($this->barbeiro);

        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.id',
                $this->agendamento->id
            )
            ->assertJsonPath(
                'data.0.barbeiro_id',
                $this->barbeiro->id
            );
    }

    /**
     * Impede contornar a restrição utilizando filtros.
     */
    public function test_barbeiro_nao_contornar_filtro_de_acesso(): void
    {
        $this->autenticar($this->barbeiro);

        $this->getJson(
            "/api/agendamentos?barbeiro_id={$this->outroBarbeiro->id}"
        )
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'data');
    }

    /**
     * Define os perfis autorizados ao gerenciamento.
     */
    public static function perfisAdministrativos(): array
    {
        return [
            'administrador' => ['admin'],
            'recepcionista' => ['recepcionista'],
        ];
    }

    /**
     * Permite gerenciamento aos perfis autorizados.
     */
    #[DataProvider('perfisAdministrativos')]
    public function test_permitir_gerenciamento(
        string $perfil
    ): void {
        $usuario = User::factory()->create([
            'role' => $perfil,
        ]);

        $this->autenticar($usuario);

        $this->verificarConsultasAdministrativas();
        $this->verificarOperacoesAdministrativas();
    }

    /**
     * Permite consultar todos os atendimentos.
     */
    private function verificarConsultasAdministrativas(): void
    {
        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data');

        $this->getJson(
            "/api/agendamentos/{$this->outroAgendamento->id}"
        )
            ->assertOk()
            ->assertJsonPath('id', $this->outroAgendamento->id);
    }

    /**
     * Permite cadastrar, confirmar e cancelar atendimentos.
     */
    private function verificarOperacoesAdministrativas(): void
    {
        $response = $this->postJson(
            '/api/agendamentos',
            $this->dadosNovoAgendamento()
        )->assertCreated();

        $id = (int) $response->json('agendamento.id');

        $this->patchJson(
            "/api/agendamentos/{$id}/status",
            ['status' => 'confirmado']
        )->assertOk()
            ->assertJsonPath('agendamento.status', 'confirmado');

        $this->deleteJson("/api/agendamentos/{$id}")
            ->assertOk()
            ->assertJsonPath('agendamento.status', 'cancelado');

        $this->assertDatabaseCount('agendamentos', 3);
        $this->assertDatabaseCount('agendamento_itens', 6);
        $this->assertSame(23, $this->produto->refresh()->estoque);
    }
}