<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\AgendamentoItem;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FactoryConsistencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verifica a persistência e a unicidade dos clientes.
     */
    public function test_factory_gera_clientes_validos(): void
    {
        $clientes = Cliente::factory()->count(5)->create();

        $this->assertDatabaseCount('clientes', 5);

        $this->assertCount(
            5,
            $clientes->pluck('email')->unique()
        );

        $this->assertCount(
            5,
            $clientes->pluck('telefone')->unique()
        );

        foreach ($clientes as $cliente) {
            $this->assertNotEmpty($cliente->nome);

            $this->assertMatchesRegularExpression(
                '/^[0-9]{11}$/',
                $cliente->telefone
            );

            $this->assertNotFalse(
                filter_var($cliente->email, FILTER_VALIDATE_EMAIL)
            );

            $this->assertNull($cliente->observacoes);
        }
    }

    /**
     * Verifica o estado personalizado de observações.
     */
    public function test_factory_gera_cliente_com_observacoes(): void
    {
        $cliente = Cliente::factory()
            ->comObservacoes()
            ->create();

        $this->assertNotEmpty($cliente->observacoes);

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'observacoes' => $cliente->observacoes,
        ]);
    }

    /**
     * Verifica os três perfis de acesso.
     */
    public function test_factory_gera_perfis_de_usuario(): void
    {
        $admin = User::factory()->admin()->create();

        $recepcionista = User::factory()
            ->recepcionista()
            ->create();

        $barbeiro = User::factory()->barbeiro()->create();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('recepcionista', $recepcionista->role);
        $this->assertSame('barbeiro', $barbeiro->role);

        $this->assertDatabaseCount('users', 3);

        foreach ([$admin, $recepcionista, $barbeiro] as $usuario) {
            $this->assertNotSame('password', $usuario->password);

            $this->assertTrue(
                Hash::check('password', $usuario->password)
            );
        }
    }

    /**
     * Verifica os usuários com e-mail não verificado.
     */
    public function test_factory_gera_usuario_nao_verificado(): void
    {
        $usuario = User::factory()
            ->barbeiro()
            ->unverified()
            ->create();

        $this->assertSame('barbeiro', $usuario->role);
        $this->assertNull($usuario->email_verified_at);
    }

    /**
     * Verifica a consistência dos produtos.
     */
    public function test_factory_gera_produto_consistente(): void
    {
        $produto = ItemCatalogo::factory()
            ->produto()
            ->create();

        $this->assertTrue($produto->isProduto());
        $this->assertTrue($produto->isAtivo());
        $this->assertTrue($produto->isDisponivel());

        $this->assertNull($produto->duracao_minutos);
        $this->assertGreaterThan(0, $produto->estoque);
        $this->assertGreaterThan(0, (float) $produto->preco);
    }

    /**
     * Verifica a consistência dos serviços.
     */
    public function test_factory_gera_servico_consistente(): void
    {
        $servico = ItemCatalogo::factory()
            ->servico()
            ->create();

        $this->assertTrue($servico->isServico());
        $this->assertTrue($servico->isAtivo());
        $this->assertTrue($servico->isDisponivel());

        $this->assertNull($servico->estoque);
        $this->assertGreaterThan(0, $servico->duracao_minutos);
        $this->assertGreaterThan(0, (float) $servico->preco);
    }

    /**
     * Verifica os estados de indisponibilidade.
     */
    public function test_factory_gera_itens_indisponiveis(): void
    {
        $produto = ItemCatalogo::factory()
            ->semEstoque()
            ->create();

        $servico = ItemCatalogo::factory()
            ->servico()
            ->inativo()
            ->create();

        $this->assertSame(0, $produto->estoque);
        $this->assertFalse($produto->isDisponivel());

        $this->assertFalse($servico->isAtivo());
        $this->assertFalse($servico->isDisponivel());
    }

    /**
     * Verifica a geração de um agendamento completo.
     */
    public function test_factory_gera_agendamento_com_relacionamentos(): void
    {
        $agendamento = Agendamento::factory()
            ->comServicoPadrao()
            ->create()
            ->load(['cliente', 'barbeiro', 'itens']);

        $this->assertInstanceOf(
            Cliente::class,
            $agendamento->cliente
        );

        $this->assertInstanceOf(
            User::class,
            $agendamento->barbeiro
        );

        $this->assertSame(
            'barbeiro',
            $agendamento->barbeiro->role
        );

        $this->assertTrue($agendamento->isPendente());
        $this->assertSame('40.00', $agendamento->valor_total);
        $this->assertSame(45, $agendamento->duracaoTotal());

        $this->assertCount(1, $agendamento->itens);

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('catalogo_itens', 1);
        $this->assertDatabaseCount('agendamentos', 1);
        $this->assertDatabaseCount('agendamento_itens', 1);
    }

    /**
     * Verifica os dados históricos do item.
     */
    public function test_factory_preserva_dados_historicos_do_item(): void
    {
        $item = AgendamentoItem::factory()
            ->create()
            ->load(['agendamento', 'itemCatalogo']);

        $this->assertInstanceOf(
            Agendamento::class,
            $item->agendamento
        );

        $this->assertInstanceOf(
            ItemCatalogo::class,
            $item->itemCatalogo
        );

        $this->assertTrue($item->isServico());

        $this->assertSame(
            $item->itemCatalogo->nome,
            $item->nome_item
        );

        $this->assertSame(
            $item->itemCatalogo->preco,
            $item->preco_unitario
        );

        $this->assertSame(
            $item->itemCatalogo->duracao_minutos,
            $item->duracao_minutos
        );

        $this->assertSame(1, $item->quantidade);
        $this->assertSame('40.00', $item->subtotal);
        $this->assertSame(45, $item->duracaoTotal());
    }

    /**
     * Verifica os estados dos agendamentos.
     */
    public function test_factory_gera_estados_de_agendamento(): void
    {
        $confirmado = Agendamento::factory()
            ->confirmado()
            ->comServicoPadrao()
            ->create();

        $concluido = Agendamento::factory()
            ->concluido()
            ->comServicoPadrao()
            ->create();

        $cancelado = Agendamento::factory()
            ->cancelado()
            ->comServicoPadrao()
            ->create();

        $this->assertTrue($confirmado->isConfirmado());
        $this->assertTrue($confirmado->ocupaHorario());

        $this->assertTrue($concluido->isConcluido());
        $this->assertTrue($concluido->isFinalizado());
        $this->assertTrue($concluido->fim->isPast());

        $this->assertTrue($cancelado->isCancelado());
        $this->assertTrue($cancelado->isFinalizado());
        $this->assertFalse($cancelado->ocupaHorario());
    }
}