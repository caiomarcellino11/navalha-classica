<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebCatalogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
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
     * Retorna dados válidos de um produto.
     */
    private function dadosProduto(): array
    {
        return [
            'nome' => 'Pomada Modeladora',
            'descricao' => 'Produto para finalização.',
            'tipo' => 'produto',
            'categoria' => 'Finalização',
            'preco' => '39.90',
            'status' => 'ativo',
            'estoque' => 30,
            'duracao_minutos' => null,
        ];
    }

    /**
     * Retorna dados válidos de um serviço.
     */
    private function dadosServico(): array
    {
        return [
            'nome' => 'Corte Masculino',
            'descricao' => 'Corte clássico masculino.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => 45,
        ];
    }

    /**
     * Cria um vínculo histórico para o item.
     */
    private function vincularAgendamento(ItemCatalogo $item): void
    {
        $agendamento = Agendamento::factory()->create();

        $agendamento->itens()->create([
            'item_catalogo_id' => $item->id,
            'nome_item' => $item->nome,
            'tipo_item' => $item->tipo,
            'quantidade' => 1,
            'preco_unitario' => $item->preco,
            'duracao_minutos' => $item->duracao_minutos,
            'subtotal' => $item->preco,
        ]);
    }

    /**
     * Verifica a listagem de produtos e serviços.
     */
    public function test_listar_catalogo(): void
    {
        $this->autenticarAdmin();

        ItemCatalogo::create($this->dadosProduto());
        ItemCatalogo::create($this->dadosServico());

        $this->get(route('web.catalogo.index'))
            ->assertOk()
            ->assertViewIs('web.catalogo.index')
            ->assertSee('Pomada Modeladora')
            ->assertSee('Corte Masculino');
    }

    /**
     * Verifica a combinação de filtros.
     */
    public function test_filtrar_catalogo(): void
    {
        $this->autenticarAdmin();

        $produto = ItemCatalogo::create(
            $this->dadosProduto()
        );

        ItemCatalogo::create($this->dadosServico());

        $this->get(route('web.catalogo.index', [
            'busca' => 'Pomada',
            'tipo' => 'produto',
            'categoria' => 'Finalização',
            'status' => 'ativo',
        ]))
            ->assertOk()
            ->assertViewHas(
                'itens',
                fn ($itens) => $itens
                    ->getCollection()
                    ->modelKeys() === [$produto->id]
            )
            ->assertDontSee('Corte Masculino');
    }

    /**
     * Verifica a ordenação por preço.
     */
    public function test_ordenar_por_preco(): void
    {
        $this->autenticarAdmin();

        $produto = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $servico = ItemCatalogo::create(
            $this->dadosServico()
        );

        $this->get(route('web.catalogo.index', [
            'ordenar_preco' => 'asc',
        ]))
            ->assertOk()
            ->assertViewHas(
                'itens',
                fn ($itens) => $itens
                    ->getCollection()
                    ->modelKeys() === [
                        $produto->id,
                        $servico->id,
                    ]
            );

        $this->get(route('web.catalogo.index', [
            'ordenar_preco' => 'desc',
        ]))
            ->assertOk()
            ->assertViewHas(
                'itens',
                fn ($itens) => $itens
                    ->getCollection()
                    ->modelKeys() === [
                        $servico->id,
                        $produto->id,
                    ]
            );
    }

    /**
     * Verifica a paginação do catálogo.
     */
    public function test_paginar_catalogo(): void
    {
        $this->autenticarAdmin();

        ItemCatalogo::factory()->count(20)->create();

        $this->get(route('web.catalogo.index'))
            ->assertOk()
            ->assertViewHas(
                'itens',
                fn ($itens) =>
                    $itens->total() === 20
                    && $itens->count() === 15
                    && $itens->lastPage() === 2
            );
    }

    /**
     * Aceita filtros vazios enviados pelo navegador.
     */
    public function test_aceitar_filtros_vazios(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.catalogo.index') .
            '?busca=&tipo=&categoria=&status=&ordenar_preco=')
            ->assertOk()
            ->assertViewIs('web.catalogo.index');
    }

    /**
     * Rejeita filtros inválidos.
     */
    public function test_rejeitar_filtros_invalidos(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.catalogo.index', [
            'tipo' => 'invalido',
            'ordenar_preco' => 'invalido',
            'page' => 0,
        ]))
            ->assertRedirect(route('web.catalogo.index'))
            ->assertSessionHasErrors([
                'tipo',
                'ordenar_preco',
                'page',
            ]);
    }

    /**
     * Verifica o formulário de cadastro.
     */
    public function test_exibir_formulario_de_cadastro(): void
    {
        $this->autenticarAdmin();

        $this->get(route('web.catalogo.create'))
            ->assertOk()
            ->assertViewIs('web.catalogo.create')
            ->assertSee('Cadastrar item')
            ->assertSee('name="_token"', false);
    }

    /**
     * Verifica o cadastro de um produto.
     */
    public function test_cadastrar_produto(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosProduto();

        $resposta = $this->post(
            route('web.catalogo.store'),
            $dados
        );

        $item = ItemCatalogo::where(
            'nome',
            $dados['nome']
        )->firstOrFail();

        $resposta
            ->assertRedirect(route('web.catalogo.show', $item))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'tipo' => 'produto',
            'estoque' => 30,
            'duracao_minutos' => null,
        ]);
    }

    /**
     * Verifica o cadastro de um serviço.
     */
    public function test_cadastrar_servico(): void
    {
        $this->autenticarAdmin();

        $dados = $this->dadosServico();

        $resposta = $this->post(
            route('web.catalogo.store'),
            $dados
        );

        $item = ItemCatalogo::where(
            'nome',
            $dados['nome']
        )->firstOrFail();

        $resposta
            ->assertRedirect(route('web.catalogo.show', $item))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'tipo' => 'servico',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);
    }

    /**
     * Rejeita preço e estoque inválidos.
     */
    public function test_rejeitar_cadastro_invalido(): void
    {
        $this->autenticarAdmin();

        $dados = array_replace($this->dadosProduto(), [
            'preco' => '-10.00',
            'estoque' => -5,
            'duracao_minutos' => 45,
        ]);

        $this->from(route('web.catalogo.create'))
            ->post(route('web.catalogo.store'), $dados)
            ->assertRedirect(route('web.catalogo.create'))
            ->assertSessionHasErrors([
                'preco',
                'estoque',
                'duracao_minutos',
            ]);

        $this->assertDatabaseCount('catalogo_itens', 0);
    }

    /**
     * Verifica a página de detalhes.
     */
    public function test_consultar_item(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->get(route('web.catalogo.show', $item))
            ->assertOk()
            ->assertViewIs('web.catalogo.show')
            ->assertSee($item->nome)
            ->assertSee($item->descricao);
    }

    /**
     * Verifica o formulário de edição.
     */
    public function test_exibir_formulario_de_edicao(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->get(route('web.catalogo.edit', $item))
            ->assertOk()
            ->assertViewIs('web.catalogo.edit')
            ->assertSee($item->nome)
            ->assertSee('Salvar alterações')
            ->assertSee('name="estoque_original"', false);
    }

    /**
     * Verifica a atualização de um produto.
     */
    public function test_atualizar_produto(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $dados = array_replace($this->dadosProduto(), [
            'nome' => 'Pomada Premium',
            'estoque' => 40,
            'estoque_original' => 30,
        ]);

        $this->put(route('web.catalogo.update', $item), $dados)
            ->assertRedirect(route('web.catalogo.show', $item))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'nome' => 'Pomada Premium',
            'estoque' => 40,
        ]);
    }

    /**
     * Verifica a atualização de um serviço sem estoque.
     */
    public function test_atualizar_servico(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosServico()
        );

        $dados = array_replace($this->dadosServico(), [
            'duracao_minutos' => 60,
            'estoque_original' => '',
        ]);

        $this->put(route('web.catalogo.update', $item), $dados)
            ->assertRedirect(route('web.catalogo.show', $item))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'estoque' => null,
            'duracao_minutos' => 60,
        ]);
    }

    /**
     * Impede um formulário antigo de sobrescrever o estoque.
     */
    public function test_impedir_sobrescrita_de_estoque(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        // Simula uma movimentação após a abertura do formulário.
        $item->update(['estoque' => 28]);

        $dados = array_replace($this->dadosProduto(), [
            'nome' => 'Nome alterado',
            'estoque' => 30,
            'estoque_original' => 30,
        ]);

        $this->put(route('web.catalogo.update', $item), $dados)
            ->assertRedirect(route('web.catalogo.edit', $item))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'nome' => 'Pomada Modeladora',
            'estoque' => 28,
        ]);
    }

    /**
     * Exige o controle de estoque nas atualizações.
     */
    public function test_rejeitar_ausencia_de_estoque_original(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->from(route('web.catalogo.edit', $item))
            ->put(
                route('web.catalogo.update', $item),
                $this->dadosProduto()
            )
            ->assertSessionHasErrors('estoque_original');

        $this->assertSame(30, $item->refresh()->estoque);
    }

    /**
     * Impede alteração de tipo em itens com histórico.
     */
    public function test_impedir_conversao_de_item_vinculado(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->vincularAgendamento($item);

        $dados = array_replace($this->dadosServico(), [
            'estoque_original' => 30,
        ]);

        $this->put(route('web.catalogo.update', $item), $dados)
            ->assertRedirect(route('web.catalogo.edit', $item))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'tipo' => 'produto',
            'estoque' => 30,
        ]);
    }

    /**
     * Permite excluir itens sem histórico.
     */
    public function test_excluir_item(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->delete(route('web.catalogo.destroy', $item))
            ->assertRedirect(route('web.catalogo.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($item);
    }

    /**
     * Preserva itens vinculados a agendamentos.
     */
    public function test_impedir_exclusao_de_item_vinculado(): void
    {
        $this->autenticarAdmin();

        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $this->vincularAgendamento($item);

        $this->delete(route('web.catalogo.destroy', $item))
            ->assertRedirect(route('web.catalogo.show', $item))
            ->assertSessionHas('error');

        $this->assertModelExists($item);
    }

    /**
     * Impede visitantes de acessar o catálogo.
     */
    public function test_bloquear_visitante(): void
    {
        $this->get(route('web.catalogo.index'))
            ->assertRedirect(route('web.login'));
    }

    /**
     * Permite consulta, mas bloqueia escrita para outros perfis.
     */
    public function test_restringir_operacoes_administrativas(): void
    {
        $item = ItemCatalogo::create(
            $this->dadosProduto()
        );

        $usuarios = [
            User::factory()->recepcionista()->create(),
            User::factory()->barbeiro()->create(),
        ];

        foreach ($usuarios as $usuario) {
            $this->actingAs($usuario, 'web');

            $this->get(route('web.catalogo.index'))
                ->assertOk()
                ->assertDontSee('+ Novo item');

            $this->get(route('web.catalogo.show', $item))
                ->assertOk()
                ->assertDontSee('Editar item')
                ->assertDontSee('Excluir item');

            $this->get(route('web.catalogo.create'))
                ->assertForbidden();

            $this->get(route('web.catalogo.edit', $item))
                ->assertForbidden();

            $this->post(
                route('web.catalogo.store'),
                $this->dadosServico()
            )->assertForbidden();

            $this->put(
                route('web.catalogo.update', $item),
                array_replace($this->dadosProduto(), [
                    'estoque_original' => 30,
                    'estoque' => 100,
                ])
            )->assertForbidden();

            $this->delete(
                route('web.catalogo.destroy', $item)
            )->assertForbidden();
        }

        $this->assertDatabaseCount('catalogo_itens', 1);

        $this->assertSame(30, $item->refresh()->estoque);
    }
}