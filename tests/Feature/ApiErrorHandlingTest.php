<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um administrador autenticado.
     */
    private function autenticarAdministrador(): array
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $user->createToken(
            'teste-erros-api',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retorna dados fictícios válidos.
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
     * Define as operações que exigem autenticação.
     */
    public static function operacoesProtegidas(): array
    {
        return [
            'listar clientes' => ['GET', false],
            'cadastrar cliente' => ['POST', false],
            'consultar cliente' => ['GET', true],
            'atualizar PATCH' => ['PATCH', true],
            'atualizar PUT' => ['PUT', true],
            'excluir cliente' => ['DELETE', true],
        ];
    }

    /**
     * Bloqueia operações realizadas sem autenticação.
     */
    #[DataProvider('operacoesProtegidas')]
    public function test_operacao_sem_autenticacao(
        string $metodo,
        bool $requerId
    ): void {
        $cliente = Cliente::create($this->dadosCliente());

        $url = $requerId
            ? "/api/clientes/{$cliente->id}"
            : '/api/clientes';

        $this->json($metodo, $url)
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('clientes', 1);

        $this->assertDatabaseHas(
            'clientes',
            $cliente->getRawOriginal()
        );
    }

    /**
     * Define operações sobre registros inexistentes.
     */
    public static function operacoesRegistroInexistente(): array
    {
        return [
            'consulta inexistente' => ['GET'],
            'atualizacao PATCH inexistente' => ['PATCH'],
            'atualizacao PUT inexistente' => ['PUT'],
            'exclusao inexistente' => ['DELETE'],
        ];
    }

    /**
     * Verifica o tratamento personalizado do erro 404.
     */
    #[DataProvider('operacoesRegistroInexistente')]
    public function test_registro_inexistente(
        string $metodo
    ): void {
        $headers = $this->autenticarAdministrador();

        $dados = in_array($metodo, ['PUT', 'PATCH'], true)
            ? $this->dadosCliente()
            : [];

        $this->json(
            $metodo,
            '/api/clientes/999999',
            $dados,
            $headers
        )->assertNotFound()
            ->assertExactJson([
                'message' => 'Recurso não encontrado.',
            ]);

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Garante resposta JSON para rotas inexistentes,
     * mesmo sem o cabeçalho Accept.
     */
    public function test_rota_api_inexistente(): void
    {
        $this->get('/api/rota-inexistente')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson([
                'message' => 'Recurso não encontrado.',
            ]);
    }

    /**
     * Bloqueia métodos HTTP não permitidos.
     */
    public function test_metodo_http_nao_permitido(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->postJson('/api/user', [], $headers)
            ->assertStatus(405)
            ->assertJsonStructure(['message']);
    }
}