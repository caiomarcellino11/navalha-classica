<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um administrador e gera um token válido.
     */
    private function autenticarAdministrador(): array
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $user->createToken(
            'teste-crud',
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
            'observacoes' => 'Cliente fictício de teste.',
        ];
    }

    /**
     * Cria um cliente no banco isolado.
     */
    private function criarCliente(): Cliente
    {
        return Cliente::create($this->dadosCliente());
    }

    /**
     * Verifica a listagem paginada sem clientes cadastrados.
     */
    public function test_listar_clientes_sem_registros(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->getJson('/api/clientes', $headers)
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15);
    }

    /**
     * Verifica a listagem paginada de clientes cadastrados.
     */
    public function test_listar_clientes(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $this->getJson('/api/clientes', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cliente->id)
            ->assertJsonPath('data.0.nome', $cliente->nome)
            ->assertJsonPath('data.0.email', $cliente->email)
            ->assertJsonPath('total', 1);
    }

    /**
     * Verifica o cadastro e a persistência dos dados.
     */
    public function test_cadastrar_cliente(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = $this->dadosCliente();

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertCreated()
            ->assertJsonPath(
                'message',
                'Cliente cadastrado com sucesso.'
            )
            ->assertJsonPath('cliente.nome', $dados['nome'])
            ->assertJsonPath('cliente.email', $dados['email']);

        $this->assertDatabaseHas('clientes', $dados);

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Verifica a consulta individual de um cliente.
     */
    public function test_consultar_cliente(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $this->getJson(
            "/api/clientes/{$cliente->id}",
            $headers
        )->assertOk()
            ->assertJsonPath('id', $cliente->id)
            ->assertJsonPath('nome', $cliente->nome)
            ->assertJsonPath('email', $cliente->email);
    }

    /**
     * Verifica a atualização e persistência dos dados.
     */
    public function test_atualizar_cliente(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $dados = array_merge($this->dadosCliente(), [
            'nome' => 'Pedro Silva Atualizado',
            'observacoes' => 'Informações atualizadas.',
        ]);

        $this->patchJson(
            "/api/clientes/{$cliente->id}",
            $dados,
            $headers
        )->assertOk()
            ->assertJsonPath(
                'message',
                'Cliente atualizado com sucesso.'
            )
            ->assertJsonPath('cliente.nome', $dados['nome']);

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nome' => $dados['nome'],
            'observacoes' => $dados['observacoes'],
        ]);

        $this->assertDatabaseMissing('clientes', [
            'id' => $cliente->id,
            'nome' => 'Pedro Silva',
        ]);

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Verifica a exclusão definitiva do cliente.
     */
    public function test_excluir_cliente(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $this->deleteJson(
            "/api/clientes/{$cliente->id}",
            [],
            $headers
        )->assertOk()
            ->assertJsonPath(
                'message',
                'Cliente excluído com sucesso.'
            );

        $this->assertDatabaseMissing('clientes', [
            'id' => $cliente->id,
        ]);

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Verifica o tratamento de um cliente inexistente.
     */
    public function test_consultar_cliente_inexistente(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->getJson('/api/clientes/999999', $headers)
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'Recurso não encontrado.',
            ]);
    }
}