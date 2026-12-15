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

class WebDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->travelTo(
            CarbonImmutable::parse('2026-12-14 15:00:00', 'UTC')
        );
    }

    /**
     * Verifica os indicadores gerais do administrador.
     */
    public function test_administrador_visualizar_indicadores(): void
    {
        $admin = User::factory()->admin()->create();

        Cliente::factory()->count(3)->create();

        ItemCatalogo::factory()->create([
            'tipo' => ItemCatalogo::TIPO_PRODUTO,
            'status' => ItemCatalogo::STATUS_ATIVO,
            'estoque' => 10,
            'duracao_minutos' => null,
        ]);

        ItemCatalogo::factory()->create([
            'tipo' => ItemCatalogo::TIPO_SERVICO,
            'status' => ItemCatalogo::STATUS_ATIVO,
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);

        ItemCatalogo::factory()->create([
            'tipo' => ItemCatalogo::TIPO_PRODUTO,
            'status' => ItemCatalogo::STATUS_INATIVO,
            'estoque' => 5,
            'duracao_minutos' => null,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertViewIs('web.painel')
            ->assertViewHas('totalClientes', 3)
            ->assertViewHas('totalProdutos', 1)
            ->assertViewHas('totalServicos', 1);
    }

    /**
     * Verifica os agendamentos do dia e os próximos atendimentos.
     */
    public function test_administrador_visualizar_agendamentos(): void
    {
        $admin = User::factory()->admin()->create();

        $barbeiro = User::factory()->barbeiro()->create();

        $agendamento = Agendamento::factory()->create([
            'barbeiro_id' => $barbeiro->id,
            'inicio' => now()->addHour(),
            'fim' => now()->addHour()->addMinutes(45),
            'status' => Agendamento::STATUS_PENDENTE,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertViewHas('agendamentosHoje', 1)
            ->assertViewHas('pendentesHoje', 1)
            ->assertViewHas('confirmadosHoje', 0)
            ->assertViewHas(
                'proximosAgendamentos',
                fn ($agenda) => $agenda->modelKeys() === [
                    $agendamento->id,
                ]
            );
    }

    /**
     * Garante que o barbeiro visualize apenas seus atendimentos.
     */
    public function test_barbeiro_visualizar_apenas_proprios_agendamentos(): void
    {
        $barbeiro = User::factory()->barbeiro()->create();

        $outroBarbeiro = User::factory()->barbeiro()->create();

        $clienteProprio = Cliente::factory()->create([
            'nome' => 'Cliente Atendimento Próprio',
        ]);

        $clienteAlheio = Cliente::factory()->create([
            'nome' => 'Cliente Atendimento Alheio',
        ]);

        $proprio = Agendamento::factory()->create([
            'cliente_id' => $clienteProprio->id,
            'barbeiro_id' => $barbeiro->id,
            'inicio' => now()->addHour(),
            'fim' => now()->addHour()->addMinutes(45),
            'status' => Agendamento::STATUS_PENDENTE,
        ]);

        Agendamento::factory()->create([
            'cliente_id' => $clienteAlheio->id,
            'barbeiro_id' => $outroBarbeiro->id,
            'inicio' => now()->addHours(2),
            'fim' => now()->addHours(2)->addMinutes(45),
            'status' => Agendamento::STATUS_CONFIRMADO,
        ]);

        $this->actingAs($barbeiro, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertViewHas('totalClientes', null)
            ->assertViewHas('agendamentosHoje', 1)
            ->assertViewHas('pendentesHoje', 1)
            ->assertViewHas('confirmadosHoje', 0)
            ->assertViewHas(
                'proximosAgendamentos',
                fn ($agenda) => $agenda->modelKeys() === [
                    $proprio->id,
                ]
            )
            ->assertSee($clienteProprio->nome)
            ->assertDontSee($clienteAlheio->nome)
            ->assertDontSee('Clientes cadastrados');
    }
}