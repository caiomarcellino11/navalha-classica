<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use App\Services\AgendamentoService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class SeederConsistencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verifica a população completa do banco.
     */
    public function test_seeder_popula_banco_corretamente(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('clientes', 12);
        $this->assertDatabaseCount('catalogo_itens', 10);
        $this->assertDatabaseCount('agendamentos', 15);
        $this->assertDatabaseCount('agendamento_itens', 23);

        $this->assertSame(
            1,
            User::where('role', 'admin')->count()
        );

        $this->assertSame(
            1,
            User::where('role', 'recepcionista')->count()
        );

        $this->assertSame(
            3,
            User::where('role', 'barbeiro')->count()
        );

        $this->assertSame(
            4,
            Cliente::whereNotNull('observacoes')->count()
        );

        $this->assertSame(
            5,
            ItemCatalogo::where(
                'tipo',
                ItemCatalogo::TIPO_PRODUTO
            )->count()
        );

        $this->assertSame(
            5,
            ItemCatalogo::where(
                'tipo',
                ItemCatalogo::TIPO_SERVICO
            )->count()
        );

        $this->assertSame(
            6,
            Agendamento::where(
                'status',
                Agendamento::STATUS_PENDENTE
            )->count()
        );

        $this->assertSame(
            6,
            Agendamento::where(
                'status',
                Agendamento::STATUS_CONFIRMADO
            )->count()
        );

        $this->assertSame(
            3,
            Agendamento::where(
                'status',
                Agendamento::STATUS_CANCELADO
            )->count()
        );

        foreach (User::all() as $usuario) {
            $this->assertFalse(
                Hash::check('password', $usuario->password)
            );

            $this->assertNotEmpty($usuario->password);
        }
    }

    /**
     * Verifica relacionamentos, valores, duração e horários.
     */
    public function test_agendamentos_gerados_sao_consistentes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $agendamentos = Agendamento::query()
            ->with([
                'cliente',
                'barbeiro',
                'itens.itemCatalogo',
            ])
            ->orderBy('inicio')
            ->get();

        foreach ($agendamentos as $agendamento) {
            $this->assertNotNull($agendamento->cliente);
            $this->assertNotNull($agendamento->barbeiro);

            $this->assertSame(
                'barbeiro',
                $agendamento->barbeiro->role
            );

            $this->assertTrue(
                $agendamento->inicio->isFuture()
            );

            $this->assertTrue(
                $agendamento->fim->greaterThan(
                    $agendamento->inicio
                )
            );

            $this->assertGreaterThanOrEqual(
                1,
                $agendamento->itens->count()
            );

            $totalCentavos = 0;
            $duracaoTotal = 0;

            foreach ($agendamento->itens as $item) {
                $this->assertNotNull($item->itemCatalogo);

                $this->assertSame(
                    $item->itemCatalogo->nome,
                    $item->nome_item
                );

                $this->assertSame(
                    $item->itemCatalogo->tipo,
                    $item->tipo_item
                );

                $this->assertSame(
                    $item->itemCatalogo->preco,
                    $item->preco_unitario
                );

                $this->assertSame(
                    $item->itemCatalogo->duracao_minutos,
                    $item->duracao_minutos
                );

                $precoCentavos = (int) str_replace(
                    '.',
                    '',
                    $item->preco_unitario
                );

                $subtotalCentavos = (int) str_replace(
                    '.',
                    '',
                    $item->subtotal
                );

                $this->assertSame(
                    $precoCentavos * $item->quantidade,
                    $subtotalCentavos
                );

                $totalCentavos += $subtotalCentavos;
                $duracaoTotal += $item->duracaoTotal();
            }

            $this->assertSame(
                $totalCentavos,
                (int) str_replace(
                    '.',
                    '',
                    $agendamento->valor_total
                )
            );

            $this->assertGreaterThan(0, $duracaoTotal);

            $this->assertSame(
                $duracaoTotal,
                $agendamento->duracaoTotal()
            );

            $this->assertLessThanOrEqual(
                720,
                $duracaoTotal
            );
        }

        $this->validarAusenciaDeConflitos($agendamentos);
    }

    /**
     * Confirma que nenhum barbeiro possui horários sobrepostos.
     */
    private function validarAusenciaDeConflitos(
        iterable $agendamentos
    ): void {
        $horarios = [];

        foreach ($agendamentos as $agendamento) {
            if (!$agendamento->ocupaHorario()) {
                continue;
            }

            $barbeiroId = $agendamento->barbeiro_id;

            if (isset($horarios[$barbeiroId])) {
                $this->assertTrue(
                    $agendamento->inicio->greaterThanOrEqualTo(
                        $horarios[$barbeiroId]
                    )
                );
            }

            $horarios[$barbeiroId] = $agendamento->fim;
        }
    }

    /**
     * Verifica as reservas e devoluções de estoque.
     */
    public function test_seeder_preserva_consistencia_do_estoque(): void
    {
        $this->seed(DatabaseSeeder::class);

        $estoquesEsperados = [
            'Pomada Modeladora' => 28,
            'Óleo para Barba' => 23,
            'Shampoo Masculino' => 20,
            'Balm para Barba' => 14,
            'Gel Fixador' => 39,
        ];

        foreach ($estoquesEsperados as $nome => $estoque) {
            $produto = ItemCatalogo::query()
                ->where('nome', $nome)
                ->firstOrFail();

            $this->assertSame($estoque, $produto->estoque);
            $this->assertGreaterThanOrEqual(0, $produto->estoque);
        }

        $this->assertSame(
            124,
            (int) ItemCatalogo::where(
                'tipo',
                ItemCatalogo::TIPO_PRODUTO
            )->sum('estoque')
        );
    }

    /**
     * Impede a população repetida de um banco.
     */
    public function test_seeder_rejeita_banco_ja_populado(): void
    {
        $this->seed(DatabaseSeeder::class);

        try {
            $this->executarSeederDiretamente();

            $this->fail(
                'O Seeder deveria rejeitar um banco populado.'
            );
        } catch (RuntimeException $e) {
            $this->assertSame(
                'A tabela users já possui registros.',
                $e->getMessage()
            );
        }

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('clientes', 12);
        $this->assertDatabaseCount('catalogo_itens', 10);
        $this->assertDatabaseCount('agendamentos', 15);
        $this->assertDatabaseCount('agendamento_itens', 23);
    }

    /**
     * Impede a geração de dados fictícios em produção.
     */
    public function test_seeder_rejeita_ambiente_de_producao(): void
    {
        $ambienteOriginal = app()->environment();

        try {
            $this->app->instance('env', 'production');

            try {
                $this->executarSeederDiretamente();

                $this->fail(
                    'O Seeder não deveria executar em produção.'
                );
            } catch (RuntimeException $e) {
                $this->assertSame(
                    'Seeder permitido apenas em desenvolvimento e testes.',
                    $e->getMessage()
                );
            }
        } finally {
            $this->app->instance('env', $ambienteOriginal);
        }

        $this->validarBancoVazio();
    }

    /**
     * Verifica o rollback completo caso a população falhe.
     */
    public function test_seeder_desfaz_registros_em_caso_de_falha(): void
    {
        $this->mock(
            AgendamentoService::class,
            function (MockInterface $mock): void {
                $mock->shouldReceive('criar')
                    ->once()
                    ->andThrow(
                        new RuntimeException('Falha simulada.')
                    );
            }
        );

        try {
            $this->executarSeederDiretamente();

            $this->fail(
                'A falha simulada deveria interromper o Seeder.'
            );
        } catch (RuntimeException $e) {
            $this->assertSame(
                'Falha simulada.',
                $e->getMessage()
            );
        }

        $this->validarBancoVazio();
    }

    /**
     * Executa o Seeder sem passar pelo comando Artisan.
     */
    private function executarSeederDiretamente(): void
    {
        $seeder = new DatabaseSeeder();

        $seeder->setContainer($this->app);

        $seeder->run();
    }

    /**
     * Confirma a ausência de registros de negócio.
     */
    private function validarBancoVazio(): void
    {
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('catalogo_itens', 0);
        $this->assertDatabaseCount('agendamentos', 0);
        $this->assertDatabaseCount('agendamento_itens', 0);
    }
}