<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um usuário autenticado com o perfil informado.
     */
    private function autenticarUsuario(string $role): array
    {
        $user = User::factory()->create([
            'role' => $role,
        ]);

        $token = $user->createToken(
            'teste-autorizacao',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retorna dados fictícios para os testes.
     */
    private function dadosCliente(): array
    {
        return [
            'nome' => 'Pedro Silva',
            'telefone' => '19900000001',
            'email' => 'pedro@example.com',
            'data_nascimento' => '2000-05-15',
            'observacoes' => 'Cliente fictício.',
        ];
    }

    /**
     * Define os dados para o cadastro de outro cliente.
     */
    private function dadosNovoCliente(): array
    {
        return [
            'nome' => 'Lucas Almeida',
            'telefone' => '19900000002',
            'email' => 'lucas@example.com',
            'data_nascimento' => '1998-08-20',
            'observacoes' => 'Novo cliente fictício.',
        ];
    }

    /**
     * Define os dados utilizados nas atualizações.
     */
    private function dadosAtualizados(): array
    {
        return array_merge($this->dadosCliente(), [
            'nome' => 'Pedro Silva Atualizado',
            'observacoes' => 'Informações atualizadas.',
        ]);
    }

    /**
     * Define a matriz de permissões dos três perfis.
     */
    public static function permissoes(): array
    {
        return [
            // Administrador
            'admin pode listar' => ['admin', 'index', 200],
            'admin pode cadastrar' => ['admin', 'store', 201],
            'admin pode consultar' => ['admin', 'show', 200],
            'admin pode atualizar PATCH' => ['admin', 'patch', 200],
            'admin pode atualizar PUT' => ['admin', 'put', 200],
            'admin pode excluir' => ['admin', 'destroy', 200],

            // Recepcionista
            'recepcao pode listar' => ['recepcionista', 'index', 200],
            'recepcao pode cadastrar' => ['recepcionista', 'store', 201],
            'recepcao pode consultar' => ['recepcionista', 'show', 200],
            'recepcao pode atualizar PATCH' => ['recepcionista', 'patch', 200],
            'recepcao pode atualizar PUT' => ['recepcionista', 'put', 200],
            'recepcao nao pode excluir' => ['recepcionista', 'destroy', 403],

            // Barbeiro
            'barbeiro nao pode listar' => ['barbeiro', 'index', 403],
            'barbeiro nao pode cadastrar' => ['barbeiro', 'store', 403],
            'barbeiro nao pode consultar' => ['barbeiro', 'show', 403],
            'barbeiro nao pode atualizar PATCH' => ['barbeiro', 'patch', 403],
            'barbeiro nao pode atualizar PUT' => ['barbeiro', 'put', 403],
            'barbeiro nao pode excluir' => ['barbeiro', 'destroy', 403],
        ];
    }

    /**
     * Executa a requisição correspondente à operação.
     */
    private function executarOperacao(
        string $operacao,
        Cliente $cliente,
        array $headers
    ): TestResponse {
        $url = "/api/clientes/{$cliente->id}";

        return match ($operacao) {
            'index' => $this->getJson('/api/clientes', $headers),
            'store' => $this->postJson(
                '/api/clientes', $this->dadosNovoCliente(), $headers
            ),
            'show' => $this->getJson($url, $headers),
            'patch' => $this->patchJson(
                $url, $this->dadosAtualizados(), $headers
            ),
            'put' => $this->putJson(
                $url, $this->dadosAtualizados(), $headers
            ),
            'destroy' => $this->deleteJson($url, [], $headers),
        };
    }

    /**
     * Verifica as permissões e a integridade dos registros.
     */
    #[DataProvider('permissoes')]
    public function test_autorizacao_por_perfil(
        string $role,
        string $operacao,
        int $statusEsperado
    ): void {
        $headers = $this->autenticarUsuario($role);
        $cliente = Cliente::create($this->dadosCliente());
        $dadosOriginais = $cliente->getRawOriginal();

        $response = $this->executarOperacao(
            $operacao, $cliente, $headers
        );

        $response->assertStatus($statusEsperado);

        if ($statusEsperado === 403) {
            $this->verificarBloqueio($response, $dadosOriginais);
            return;
        }

        $this->verificarOperacaoPermitida(
            $operacao, $cliente, $response
        );
    }

    /**
     * Garante que operações bloqueadas preservem o banco.
     */
    private function verificarBloqueio(
        TestResponse $response,
        array $dadosOriginais
    ): void {
        $response->assertExactJson([
            'message' => 'Você não possui permissão para realizar esta operação.',
        ]);

        $this->assertDatabaseCount('clientes', 1);

        $this->assertDatabaseHas('clientes', $dadosOriginais);

        $this->assertDatabaseMissing('clientes', [
            'email' => 'lucas@example.com',
        ]);
    }

    /**
     * Verifica os efeitos das operações autorizadas.
     */
    private function verificarOperacaoPermitida(
        string $operacao,
        Cliente $cliente,
        TestResponse $response
    ): void {
        switch ($operacao) {
            case 'index':
                $response->assertJsonCount(1, 'data')
                    ->assertJsonPath('data.0.id', $cliente->id);
                break;

            case 'show':
                $response->assertJsonPath('id', $cliente->id)
                    ->assertJsonPath('nome', $cliente->nome);
                break;

            case 'store':
                $this->assertDatabaseCount('clientes', 2);
                $this->assertDatabaseHas(
                    'clientes',
                    $this->dadosNovoCliente()
                );
                break;

            case 'patch':
            case 'put':
                $this->assertDatabaseHas('clientes', [
                    'id' => $cliente->id,
                    ...$this->dadosAtualizados(),
                ]);
                $this->assertDatabaseCount('clientes', 1);
                break;

            case 'destroy':
                $this->assertDatabaseMissing('clientes', [
                    'id' => $cliente->id,
                ]);
                $this->assertDatabaseCount('clientes', 0);
                break;
        }
    }
}