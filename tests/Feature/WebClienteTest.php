<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebClienteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Retorna dados fictícios válidos para cadastro.
     */
    private function dadosCliente(): array
    {
        return [
            'nome' => 'Cliente Teste',
            'telefone' => '19999990001',
            'email' => 'cliente@example.com',
            'data_nascimento' => '1995-05-10',
            'observacoes' => 'Prefere corte clássico.',
        ];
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
     * Verifica a listagem de clientes.
     */
    public function test_listar_clientes(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        $this->get(route('web.clientes.index'))
            ->assertOk()
            ->assertViewIs('web.clientes.index')
            ->assertSee($cliente->nome);
    }

    /**
     * Verifica a busca por nome.
     */
    public function test_buscar_cliente_por_nome(): void
    {
        $this->autenticarAdmin();

        Cliente::factory()->create([
            'nome' => 'Carlos Almeida',
        ]);

        Cliente::factory()->create([
            'nome' => 'Pedro Oliveira',
        ]);

        $this->get(route('web.clientes.index', [
            'busca' => 'Carlos',
        ]))
            ->assertOk()
            ->assertSee('Carlos Almeida')
            ->assertDontSee('Pedro Oliveira');
    }

    /**
     * Verifica a busca pelo identificador.
     */
    public function test_buscar_cliente_por_id(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        $outro = Cliente::factory()->create();

        $this->get(route('web.clientes.index', [
            'busca' => $cliente->id,
        ]))
            ->assertOk()
            ->assertViewHas(
                'clientes',
                fn ($clientes) => $clientes
                    ->getCollection()
                    ->modelKeys() === [$cliente->id]
            )
            ->assertDontSee($outro->email);
    }

    /**
     * Verifica a paginação da listagem.
     */
    public function test_paginar_clientes(): void
    {
        $this->autenticarAdmin();

        Cliente::factory()->count(20)->create();

        $this->get(route('web.clientes.index'))
            ->assertOk()
            ->assertViewHas(
                'clientes',
                fn ($clientes) =>
                    $clientes->total() === 20
                    && $clientes->count() === 15
                    && $clientes->lastPage() === 2
            );
    }

    /**
     * Verifica a renderização do formulário de cadastro.
     */
    public function test_exibir_formulario_de_cadastro(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.clientes.create'))
            ->assertOk()
            ->assertViewIs('web.clientes.create')
            ->assertSee('Novo cliente')
            ->assertSee('Cadastrar cliente')
            ->assertSee('name="_token"', false);
    }

    /**
     * Verifica o cadastro de um cliente.
     */
    public function test_cadastrar_cliente(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosCliente();

        $resposta = $this->post(
            route('web.clientes.store'),
            $dados
        );

        $this->assertDatabaseHas('clientes', $dados);

        $cliente = Cliente::where(
            'email',
            $dados['email']
        )->firstOrFail();

        $resposta
            ->assertRedirect(
                route('web.clientes.show', $cliente)
            )
            ->assertSessionHas('success');
    }

    /**
     * Rejeita dados inválidos no cadastro.
     */
    public function test_rejeitar_cadastro_invalido(): void
    {
        $this->autenticarAdmin();

        $this->from(route('web.clientes.create'))
            ->post(route('web.clientes.store'), [])
            ->assertRedirect(route('web.clientes.create'))
            ->assertSessionHasErrors([
                'nome',
                'telefone',
                'email',
                'data_nascimento',
            ]);

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Impede telefone e e-mail duplicados.
     */
    public function test_rejeitar_dados_duplicados(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosCliente();

        Cliente::create($dados);

        $this->from(route('web.clientes.create'))
            ->post(route('web.clientes.store'), $dados)
            ->assertSessionHasErrors([
                'telefone',
                'email',
            ]);

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Verifica a página de detalhes.
     */
    public function test_consultar_cliente(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        $this->get(
            route('web.clientes.show', $cliente)
        )
            ->assertOk()
            ->assertViewIs('web.clientes.show')
            ->assertSee($cliente->nome)
            ->assertSee($cliente->email);
    }

    /**
     * Verifica a página de edição.
     */
    public function test_exibir_formulario_de_edicao(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        $this->get(
            route('web.clientes.edit', $cliente)
        )
            ->assertOk()
            ->assertViewIs('web.clientes.edit')
            ->assertSee($cliente->nome)
            ->assertSee('Salvar alterações');
    }

    /**
     * Verifica a atualização dos dados.
     */
    public function test_atualizar_cliente(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::create(
            $this->dadosCliente()
        );

        $dados = $this->dadosCliente();

        $dados['nome'] = 'Cliente Atualizado';

        $this->put(
            route('web.clientes.update', $cliente),
            $dados
        )
            ->assertRedirect(
                route('web.clientes.show', $cliente)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nome' => 'Cliente Atualizado',
        ]);
    }

    /**
     * Permite excluir clientes sem histórico.
     */
    public function test_excluir_cliente(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        $this->delete(
            route('web.clientes.destroy', $cliente)
        )
            ->assertRedirect(route('web.clientes.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($cliente);
    }

    /**
     * Preserva clientes vinculados a agendamentos.
     */
    public function test_impedir_exclusao_cliente_vinculado(): void
    {
        $this->autenticarAdmin();

        $cliente = Cliente::factory()->create();

        Agendamento::factory()->create([
            'cliente_id' => $cliente->id,
        ]);

        $this->delete(
            route('web.clientes.destroy', $cliente)
        )
            ->assertRedirect(
                route('web.clientes.show', $cliente)
            )
            ->assertSessionHas('error');

        $this->assertModelExists($cliente);
    }

    /**
     * Impede visitantes de acessar clientes.
     */
    public function test_bloquear_visitante(): void
    {
        $this->get(route('web.clientes.index'))
            ->assertRedirect(route('web.login'));
    }

    /**
     * Impede barbeiros de gerenciar clientes.
     */
    public function test_bloquear_barbeiro(): void
    {
        $barbeiro = User::factory()->barbeiro()->create();

        $cliente = Cliente::factory()->create();

        $this->actingAs($barbeiro, 'web');

        $this->get(route('web.clientes.index'))
            ->assertForbidden();

        $this->get(route('web.clientes.create'))
            ->assertForbidden();

        $this->get(route('web.clientes.show', $cliente))
            ->assertForbidden();

        $this->get(route('web.clientes.edit', $cliente))
            ->assertForbidden();

        $this->post(
            route('web.clientes.store'),
            $this->dadosCliente()
        )->assertForbidden();

        $this->put(
            route('web.clientes.update', $cliente),
            $this->dadosCliente()
        )->assertForbidden();

        $this->delete(
            route('web.clientes.destroy', $cliente)
        )->assertForbidden();

        $this->assertModelExists($cliente);

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Permite que o recepcionista gerencie clientes.
     */
    public function test_recepcionista_gerenciar_clientes(): void
    {
        $usuario = User::factory()->recepcionista()->create();

        $this->actingAs($usuario, 'web');

        $this->get(route('web.clientes.index'))
            ->assertOk();

        $this->get(route('web.clientes.create'))
            ->assertOk();

        $this->post(
            route('web.clientes.store'),
            $this->dadosCliente()
        )->assertSessionHas('success');

        $cliente = Cliente::where(
            'email',
            'cliente@example.com'
        )->firstOrFail();

        $this->get(route('web.clientes.edit', $cliente))
            ->assertOk();

        $this->put(
            route('web.clientes.update', $cliente),
            ['nome' => 'Cliente Editado']
        )->assertSessionHas('success');

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nome' => 'Cliente Editado',
        ]);
    }

    /**
     * Impede recepcionistas de excluir clientes.
     */
    public function test_recepcionista_nao_pode_excluir(): void
    {
        $usuario = User::factory()->recepcionista()->create();

        $cliente = Cliente::factory()->create();

        $this->actingAs($usuario, 'web')
            ->delete(
                route('web.clientes.destroy', $cliente)
            )
            ->assertForbidden();

        $this->assertModelExists($cliente);
    }

    /**
     * Redireciona filtros inválidos para uma URL válida.
     */
    public function test_rejeitar_filtros_invalidos(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.clientes.index', [
            'page' => 0,
            'per_page' => 101,
        ]))
            ->assertRedirect(route('web.clientes.index'))
            ->assertSessionHasErrors([
                'page',
                'per_page',
            ]);
    }
}