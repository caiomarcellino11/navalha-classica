<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prepara os cabeçalhos conforme o perfil informado.
     */
    private function autenticarUsuario(?string $role): array
    {
        if ($role === null) {
            return ['Accept' => 'application/json'];
        }

        $usuario = User::factory()->create([
            'role' => $role,
        ]);

        $token = $usuario->createToken(
            'teste-autorizacao-catalogo',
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
            'duracao_minutos' => null,
        ];
    }

    /**
     * Retorna os dados de um novo serviço.
     */
    private function dadosNovoItem(): array
    {
        return [
            'nome' => 'Corte degradê',
            'descricao' => 'Corte masculino com acabamento.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => 45,
        ];
    }

    /**
     * Retorna os dados utilizados na atualização.
     */
    private function dadosAtualizados(): array
    {
        return array_replace($this->dadosProduto(), [
            'nome' => 'Pomada modeladora premium',
            'preco' => '55.90',
            'estoque' => 15,
        ]);
    }

    /**
     * Define a matriz de permissões do catálogo.
     */
    public static function permissoes(): array
    {
        return [
            // Administrador
            'admin pode listar' => ['admin', 'index', 200],
            'admin pode consultar' => ['admin', 'show', 200],
            'admin pode cadastrar' => ['admin', 'store', 201],
            'admin pode atualizar PUT' => ['admin', 'put', 200],
            'admin pode atualizar PATCH' => ['admin', 'patch', 200],
            'admin pode excluir' => ['admin', 'destroy', 200],

            // Recepcionista
            'recepcao pode listar' => ['recepcionista', 'index', 200],
            'recepcao pode consultar' => ['recepcionista', 'show', 200],
            'recepcao nao pode cadastrar' => ['recepcionista', 'store', 403],
            'recepcao nao pode atualizar PUT' => ['recepcionista', 'put', 403],
            'recepcao nao pode atualizar PATCH' => ['recepcionista', 'patch', 403],
            'recepcao nao pode excluir' => ['recepcionista', 'destroy', 403],

            // Barbeiro
            'barbeiro pode listar' => ['barbeiro', 'index', 200],
            'barbeiro pode consultar' => ['barbeiro', 'show', 200],
            'barbeiro nao pode cadastrar' => ['barbeiro', 'store', 403],
            'barbeiro nao pode atualizar PUT' => ['barbeiro', 'put', 403],
            'barbeiro nao pode atualizar PATCH' => ['barbeiro', 'patch', 403],
            'barbeiro nao pode excluir' => ['barbeiro', 'destroy', 403],

            // Requisições sem autenticação
            'anonimo nao pode listar' => [null, 'index', 401],
            'anonimo nao pode consultar' => [null, 'show', 401],
            'anonimo nao pode cadastrar' => [null, 'store', 401],
            'anonimo nao pode atualizar PUT' => [null, 'put', 401],
            'anonimo nao pode atualizar PATCH' => [null, 'patch', 401],
            'anonimo nao pode excluir' => [null, 'destroy', 401],
        ];
    }

    /**
     * Executa a requisição correspondente à operação.
     */
    private function executarOperacao(
        string $operacao,
        ItemCatalogo $item,
        array $headers
    ): TestResponse {
        $url = "/api/catalogo/{$item->id}";

        return match ($operacao) {
            'index' => $this->getJson('/api/catalogo', $headers),
            'show' => $this->getJson($url, $headers),
            'store' => $this->postJson(
                '/api/catalogo', $this->dadosNovoItem(), $headers
            ),
            'put' => $this->putJson(
                $url, $this->dadosAtualizados(), $headers
            ),
            'patch' => $this->patchJson(
                $url, ['estoque' => 15], $headers
            ),
            'destroy' => $this->deleteJson($url, [], $headers),
        };
    }

    /**
     * Verifica a autorização e a integridade dos registros.
     */
    #[DataProvider('permissoes')]
    public function test_autorizacao_por_perfil(
        ?string $role,
        string $operacao,
        int $statusEsperado
    ): void {
        $headers = $this->autenticarUsuario($role);
        $item = ItemCatalogo::create($this->dadosProduto())->refresh();
        $dadosOriginais = $item->getRawOriginal();

        $response = $this->executarOperacao(
            $operacao, $item, $headers
        );

        $response->assertStatus($statusEsperado);

        if (in_array($statusEsperado, [401, 403], true)) {
            $this->verificarBloqueio(
                $response, $dadosOriginais, $statusEsperado
            );
            return;
        }

        $this->verificarOperacaoPermitida(
            $operacao, $item, $response
        );
    }

    /**
     * Garante que operações bloqueadas não alterem o banco.
     */
    private function verificarBloqueio(
        TestResponse $response,
        array $dadosOriginais,
        int $status
    ): void {
        if ($status === 403) {
            $response->assertExactJson([
                'message' => 'Você não possui permissão para realizar esta operação.',
            ]);
        }

        $this->assertDatabaseCount('catalogo_itens', 1);

        $this->assertDatabaseHas(
            'catalogo_itens',
            $dadosOriginais
        );

        $this->assertDatabaseMissing('catalogo_itens', [
            'nome' => 'Corte degradê',
        ]);
    }

    /**
     * Verifica os efeitos das operações autorizadas.
     */
    private function verificarOperacaoPermitida(
        string $operacao,
        ItemCatalogo $item,
        TestResponse $response
    ): void {
        switch ($operacao) {
            case 'index':
                $response->assertJsonCount(1, 'data')
                    ->assertJsonPath('data.0.id', $item->id);
                break;

            case 'show':
                $response->assertJsonPath('id', $item->id)
                    ->assertJsonPath('nome', $item->nome);
                break;

            case 'store':
                $this->assertDatabaseCount('catalogo_itens', 2);
                $this->assertDatabaseHas(
                    'catalogo_itens',
                    $this->dadosNovoItem()
                );
                break;

            case 'put':
                $this->assertDatabaseHas('catalogo_itens', [
                    'id' => $item->id,
                    ...$this->dadosAtualizados(),
                ]);

                $this->assertDatabaseCount('catalogo_itens', 1);
                break;

            case 'patch':
                $this->assertDatabaseHas('catalogo_itens', [
                    'id' => $item->id,
                    'nome' => $item->nome,
                    'preco' => $item->preco,
                    'estoque' => 15,
                ]);

                $this->assertDatabaseCount('catalogo_itens', 1);
                break;

            case 'destroy':
                $this->assertDatabaseMissing('catalogo_itens', [
                    'id' => $item->id,
                ]);

                $this->assertDatabaseCount('catalogo_itens', 0);
                break;
        }
    }
}