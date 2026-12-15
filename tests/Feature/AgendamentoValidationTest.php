<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendamentoValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $barbeiro;
    private Cliente $cliente;
    private ItemCatalogo $servico;
    private ItemCatalogo $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararAutenticacao();
        $this->prepararCliente();
        $this->prepararCatalogo();
    }

    /**
     * Prepara usuários e autenticação real.
     */
    private function prepararAutenticacao(): void
    {
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->barbeiro = User::factory()->create([
            'role' => 'barbeiro',
        ]);

        $token = $this->admin
            ->createToken('teste-validacao')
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
     * Retorna uma requisição válida.
     */
    private function dadosAgendamento(): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'barbeiro_id' => $this->barbeiro->id,
            'inicio' => now('America/Sao_Paulo')
                ->addDay()
                ->setTime(14, 0)
                ->format('Y-m-d\TH:i:sP'),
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
     * Confirma que uma requisição inválida não alterou o banco.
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
     * Verifica a rejeição de uma solicitação inválida.
     */
    private function verificarRejeicao(
        array $dados,
        string $campo
    ): void {
        $this->postJson('/api/agendamentos', $dados)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $this->verificarBancoPreservado();
    }

    /**
     * Fornece diferentes cenários de entrada inválida.
     */
    public static function dadosInvalidos(): array
    {
        return [
            'cliente obrigatório' => [
                'cliente_id', null, 'cliente_id',
            ],

            'cliente inexistente' => [
                'cliente_id', 999999, 'cliente_id',
            ],

            'cliente negativo' => [
                'cliente_id', -1, 'cliente_id',
            ],

            'barbeiro obrigatório' => [
                'barbeiro_id', null, 'barbeiro_id',
            ],

            'barbeiro inexistente' => [
                'barbeiro_id', 999999, 'barbeiro_id',
            ],

            'horário obrigatório' => [
                'inicio', null, 'inicio',
            ],

            'formato de horário inválido' => [
                'inicio', 'amanhã às 14h', 'inicio',
            ],

            'horário retroativo' => [
                'inicio',
                '2000-01-01T14:00:00-03:00',
                'inicio',
            ],

            'itens obrigatórios' => [
                'itens', null, 'itens',
            ],

            'lista vazia' => [
                'itens', [], 'itens',
            ],

            'lista em formato incorreto' => [
                'itens',
                ['primeiro' => [
                    'item_catalogo_id' => 1,
                    'quantidade' => 1,
                ]],
                'itens',
            ],

            'item obrigatório' => [
                'itens.0.item_catalogo_id',
                null,
                'itens.0.item_catalogo_id',
            ],

            'item inexistente' => [
                'itens.0.item_catalogo_id',
                999999,
                'itens.0.item_catalogo_id',
            ],

            'quantidade obrigatória' => [
                'itens.0.quantidade',
                null,
                'itens.0.quantidade',
            ],

            'quantidade igual a zero' => [
                'itens.0.quantidade',
                0,
                'itens.0.quantidade',
            ],

            'quantidade fracionária' => [
                'itens.0.quantidade',
                1.5,
                'itens.0.quantidade',
            ],

            'quantidade acima do limite' => [
                'itens.0.quantidade',
                101,
                'itens.0.quantidade',
            ],

            'preço enviado dentro do item' => [
                'itens.0.preco_unitario',
                '0.01',
                'itens.0',
            ],

            'observações muito extensas' => [
                'observacoes',
                str_repeat('a', 2001),
                'observacoes',
            ],

            'manipulação do status inicial' => [
                'status',
                'confirmado',
                'status',
            ],

            'manipulação do horário final' => [
                'fim',
                '2027-01-01T14:00:00-03:00',
                'fim',
            ],

            'manipulação do valor total' => [
                'valor_total',
                '0.01',
                'valor_total',
            ],
        ];
    }

    /**
     * Valida diferentes entradas inválidas.
     */
    #[DataProvider('dadosInvalidos')]
    public function test_rejeitar_dados_invalidos(
        string $caminho,
        mixed $valor,
        string $campo
    ): void {
        $dados = $this->dadosAgendamento();

        data_set($dados, $caminho, $valor);

        $this->verificarRejeicao($dados, $campo);
    }

    /**
     * Impede cadastrar profissionais com perfil incorreto.
     */
    public function test_rejeitar_usuario_sem_perfil_barbeiro(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['barbeiro_id'] = $this->admin->id;

        $this->verificarRejeicao($dados, 'barbeiro_id');
    }

    /**
     * Impede a duplicação de itens.
     */
    public function test_rejeitar_itens_duplicados(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'][] = $dados['itens'][0];

        $this->verificarRejeicao(
            $dados,
            'itens.2.item_catalogo_id'
        );
    }

    /**
     * Impede reservas superiores ao estoque disponível.
     */
    public function test_rejeitar_estoque_insuficiente(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'][1]['quantidade'] = 26;

        $this->verificarRejeicao(
            $dados,
            'itens.1.quantidade'
        );
    }

    /**
     * Impede agendamentos contendo apenas produtos.
     */
    public function test_rejeitar_agendamento_sem_servico(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'] = [
            $dados['itens'][1],
        ];

        $this->verificarRejeicao($dados, 'itens');
    }

    /**
     * Impede a utilização de itens desativados.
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
    }

    /**
     * Impede atendimentos com duração superior ao limite.
     */
    public function test_rejeitar_duracao_excessiva(): void
    {
        $dados = $this->dadosAgendamento();

        $dados['itens'][0]['quantidade'] = 17;

        $this->verificarRejeicao($dados, 'itens');
    }

    /**
     * Fornece atualizações de status inválidas.
     */
    public static function statusInvalidos(): array
    {
        return [
            'status obrigatório' => [
                ['status' => null],
                'status',
            ],

            'status inexistente' => [
                ['status' => 'invalido'],
                'status',
            ],

            'retorno para pendente' => [
                ['status' => 'pendente'],
                'status',
            ],

            'alteração do valor total' => [
                [
                    'status' => 'confirmado',
                    'valor_total' => '0.01',
                ],
                'valor_total',
            ],

            'alteração do horário' => [
                [
                    'status' => 'confirmado',
                    'inicio' => '2027-01-01T14:00:00-03:00',
                ],
                'inicio',
            ],
        ];
    }

    /**
     * Impede alterações inválidas de status e campos reservados.
     */
    #[DataProvider('statusInvalidos')]
    public function test_rejeitar_atualizacao_invalida(
        array $dados,
        string $campo
    ): void {
        $response = $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento()
        )->assertCreated();

        $id = (int) $response->json('agendamento.id');

        $this->patchJson(
            "/api/agendamentos/{$id}/status",
            $dados
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $agendamento = Agendamento::findOrFail($id);

        $this->assertTrue($agendamento->isPendente());
        $this->assertSame('131.80', $agendamento->valor_total);
        $this->assertSame(23, $this->produto->refresh()->estoque);
        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 2);
    }
}