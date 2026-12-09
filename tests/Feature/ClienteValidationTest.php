<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteValidationTest extends TestCase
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
            'teste-validacao',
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
     * Cria um cliente no banco de testes.
     */
    private function criarCliente(array $alteracoes = []): Cliente
    {
        return Cliente::create(
            array_merge($this->dadosCliente(), $alteracoes)
        );
    }

    /**
     * Impede o cadastro sem os campos obrigatórios.
     */
    public function test_campos_obrigatorios(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->postJson('/api/clientes', [], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nome',
                'telefone',
                'email',
                'data_nascimento',
            ]);

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Impede o cadastro com e-mail inválido.
     */
    public function test_email_invalido(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = $this->dadosCliente();
        $dados['email'] = 'email-invalido';

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Impede o cadastro com data inválida.
     */
    public function test_data_nascimento_invalida(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = $this->dadosCliente();
        $dados['data_nascimento'] = 'data-invalida';

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('data_nascimento');

        $this->assertDatabaseCount('clientes', 0);
    }

    /**
     * Impede o cadastro com e-mail duplicado.
     */
    public function test_email_duplicado(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente();

        $dados = $this->dadosCliente();
        $dados['telefone'] = '19900000002';

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Impede o cadastro com telefone duplicado.
     */
    public function test_telefone_duplicado(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente();

        $dados = $this->dadosCliente();
        $dados['email'] = 'outro@example.com';

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('telefone');

        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * Permite o cadastro sem observações.
     */
    public function test_observacoes_sao_opcionais(): void
    {
        $headers = $this->autenticarAdministrador();

        $dados = $this->dadosCliente();

        unset($dados['observacoes']);

        $this->postJson('/api/clientes', $dados, $headers)
            ->assertCreated();

        $this->assertDatabaseHas('clientes', [
            'email' => $dados['email'],
            'observacoes' => null,
        ]);
    }

    /**
     * Permite manter o próprio e-mail e telefone.
     */
    public function test_atualizacao_mantem_dados_unicos(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $dados = $this->dadosCliente();
        $dados['nome'] = 'Pedro Atualizado';

        $this->patchJson(
            "/api/clientes/{$cliente->id}",
            $dados,
            $headers
        )->assertOk();

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nome' => 'Pedro Atualizado',
            'email' => $cliente->email,
            'telefone' => $cliente->telefone,
        ]);
    }

    /**
     * Impede utilizar dados únicos de outro cliente.
     */
    public function test_atualizacao_com_dados_duplicados(): void
    {
        $headers = $this->autenticarAdministrador();

        $cliente = $this->criarCliente();

        $outroCliente = $this->criarCliente([
            'nome' => 'Lucas Almeida',
            'email' => 'lucas@example.com',
            'telefone' => '19900000002',
        ]);

        $dados = $this->dadosCliente();
        $dados['email'] = $outroCliente->email;
        $dados['telefone'] = $outroCliente->telefone;

        $this->patchJson(
            "/api/clientes/{$cliente->id}",
            $dados,
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'telefone']);

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'email' => $cliente->email,
            'telefone' => $cliente->telefone,
        ]);

        $this->assertDatabaseCount('clientes', 2);
    }
}