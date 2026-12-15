<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogoCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um administrador autenticado.
     */
    private function autenticarAdministrador(): array
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $usuario->createToken(
            'teste-catalogo',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retorna os dados fictícios de um produto.
     */
    private function dadosProduto(): array
    {
        return [
            'nome' => 'Pomada modeladora',
            'descricao' => 'Pomada para finalização de cabelos.',
            'tipo' => 'produto',
            'categoria' => 'Finalizadores',
            'preco' => '45.90',
            'status' => 'ativo',
            'estoque' => 25,
        ];
    }

    /**
     * Retorna os dados fictícios de um serviço.
     */
    private function dadosServico(): array
    {
        return [
            'nome' => 'Corte degradê',
            'descricao' => 'Corte masculino com acabamento.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'duracao_minutos' => 45,
        ];
    }

    /**
     * Cria um produto no banco isolado.
     */
    private function criarProduto(): ItemCatalogo
    {
        return ItemCatalogo::create(
            $this->dadosProduto()
        )->refresh();
    }

    /**
     * Cria um serviço no banco isolado.
     */
    private function criarServico(): ItemCatalogo
    {
        return ItemCatalogo::create(
            $this->dadosServico()
        )->refresh();
    }

    /**
     * Verifica o cadastro de um produto.
     */
    public function test_cadastrar_produto(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->postJson(
            '/api/catalogo',
            $this->dadosProduto(),
            $headers
        )->assertCreated()
            ->assertJsonPath('message', 'Item cadastrado com sucesso.')
            ->assertJsonPath('item.nome', 'Pomada modeladora')
            ->assertJsonPath('item.tipo', 'produto')
            ->assertJsonPath('item.preco', '45.90')
            ->assertJsonPath('item.estoque', 25)
            ->assertJsonPath('item.duracao_minutos', null)
            ->assertJsonPath('item.disponivel', true);

        $this->assertDatabaseHas('catalogo_itens', [
            'nome' => 'Pomada modeladora',
            'tipo' => 'produto',
            'estoque' => 25,
            'duracao_minutos' => null,
        ]);

        $this->assertDatabaseCount('catalogo_itens', 1);
    }

    /**
     * Verifica o cadastro de um serviço.
     */
    public function test_cadastrar_servico(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->postJson(
            '/api/catalogo',
            $this->dadosServico(),
            $headers
        )->assertCreated()
            ->assertJsonPath('item.nome', 'Corte degradê')
            ->assertJsonPath('item.tipo', 'servico')
            ->assertJsonPath('item.preco', '40.00')
            ->assertJsonPath('item.estoque', null)
            ->assertJsonPath('item.duracao_minutos', 45)
            ->assertJsonPath('item.disponivel', true);

        $this->assertDatabaseHas('catalogo_itens', [
            'nome' => 'Corte degradê',
            'tipo' => 'servico',
            'duracao_minutos' => 45,
            'estoque' => null,
        ]);

        $this->assertDatabaseCount('catalogo_itens', 1);
    }

    /**
     * Verifica a consulta individual de um item.
     */
    public function test_consultar_item(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarProduto();

        $this->getJson(
            "/api/catalogo/{$item->id}",
            $headers
        )->assertOk()
            ->assertJsonPath('id', $item->id)
            ->assertJsonPath('nome', $item->nome)
            ->assertJsonPath('tipo', 'produto')
            ->assertJsonPath('preco', '45.90')
            ->assertJsonPath('estoque', 25);
    }

    /**
     * Verifica a atualização parcial de um produto.
     */
    public function test_atualizar_produto_com_patch(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarProduto();

        $this->patchJson(
            "/api/catalogo/{$item->id}",
            ['estoque' => 15],
            $headers
        )->assertOk()
            ->assertJsonPath('message', 'Item atualizado com sucesso.')
            ->assertJsonPath('item.estoque', 15)
            ->assertJsonPath('item.nome', $item->nome)
            ->assertJsonPath('item.preco', '45.90');

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'nome' => $item->nome,
            'estoque' => 15,
            'tipo' => 'produto',
        ]);

        $this->assertDatabaseCount('catalogo_itens', 1);
    }

    /**
     * Verifica a atualização completa de um serviço.
     */
    public function test_atualizar_servico_com_put(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarServico();

        $dados = array_replace($this->dadosServico(), [
            'nome' => 'Corte degradê premium',
            'preco' => '55.00',
            'duracao_minutos' => 60,
        ]);

        $this->putJson(
            "/api/catalogo/{$item->id}",
            $dados,
            $headers
        )->assertOk()
            ->assertJsonPath('item.nome', 'Corte degradê premium')
            ->assertJsonPath('item.preco', '55.00')
            ->assertJsonPath('item.duracao_minutos', 60)
            ->assertJsonPath('item.estoque', null);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'nome' => 'Corte degradê premium',
            'duracao_minutos' => 60,
            'estoque' => null,
        ]);
    }

    /**
     * Verifica a conversão de produto para serviço.
     */
    public function test_converter_produto_em_servico(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarProduto();

        $this->putJson(
            "/api/catalogo/{$item->id}",
            $this->dadosServico(),
            $headers
        )->assertOk()
            ->assertJsonPath('item.tipo', 'servico')
            ->assertJsonPath('item.estoque', null)
            ->assertJsonPath('item.duracao_minutos', 45);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'tipo' => 'servico',
            'estoque' => null,
            'duracao_minutos' => 45,
        ]);
    }

    /**
     * Verifica a conversão parcial de serviço para produto.
     */
    public function test_converter_servico_em_produto_com_patch(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarServico();

        $dados = array_replace($this->dadosProduto(), [
            'duracao_minutos' => null,
        ]);

        $this->patchJson(
            "/api/catalogo/{$item->id}",
            $dados,
            $headers
        )->assertOk()
            ->assertJsonPath('item.tipo', 'produto')
            ->assertJsonPath('item.estoque', 25)
            ->assertJsonPath('item.duracao_minutos', null);

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'tipo' => 'produto',
            'estoque' => 25,
            'duracao_minutos' => null,
        ]);
    }

    /**
     * Verifica a exclusão de um item.
     */
    public function test_excluir_item(): void
    {
        $headers = $this->autenticarAdministrador();
        $item = $this->criarProduto();

        $this->deleteJson(
            "/api/catalogo/{$item->id}",
            [],
            $headers
        )->assertOk()
            ->assertJsonPath('message', 'Item excluído com sucesso.');

        $this->assertDatabaseMissing('catalogo_itens', [
            'id' => $item->id,
        ]);

        $this->assertDatabaseCount('catalogo_itens', 0);
    }

    /**
     * Verifica o tratamento de um item inexistente.
     */
    public function test_consultar_item_inexistente(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->getJson('/api/catalogo/999999', $headers)
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'Recurso não encontrado.',
            ]);
    }
}