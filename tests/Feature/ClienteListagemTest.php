<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClienteListagemTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um administrador com token de autenticação.
     */
    private function autenticarAdministrador(): array
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $usuario->createToken(
            'teste-listagem',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Cria um cliente fictício com dados únicos.
     */
    private function criarCliente(
        string $nome,
        int $numero
    ): Cliente {
        return Cliente::create([
            'nome' => $nome,
            'telefone' => sprintf('199%08d', $numero),
            'email' => "cliente{$numero}@example.com",
            'data_nascimento' => '2000-05-15',
            'observacoes' => 'Cliente fictício de teste.',
        ]);
    }

    /**
     * Verifica o limite padrão de 15 registros por página.
     */
    public function test_paginacao_padrao(): void
    {
        $headers = $this->autenticarAdministrador();

        for ($i = 1; $i <= 16; $i++) {
            $this->criarCliente(
                sprintf('Cliente %02d', $i),
                $i
            );
        }

        $this->getJson('/api/clientes', $headers)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('total', 16)
            ->assertJsonPath('last_page', 2);
    }

    /**
     * Verifica a paginação personalizada e a ordenação.
     */
    public function test_paginacao_personalizada(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Carlos Silva', 1);
        $this->criarCliente('Ana Souza', 2);
        $this->criarCliente('Bruno Almeida', 3);

        $this->getJson(
            '/api/clientes?per_page=2&page=2',
            $headers
        )->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.nome', 'Carlos Silva');
    }

    /**
     * Verifica a ordenação por nome e ID em caso de empate.
     */
    public function test_ordenacao_consistente(): void
    {
        $headers = $this->autenticarAdministrador();

        $carlos = $this->criarCliente('Carlos Silva', 1);
        $primeiro = $this->criarCliente('Ana Souza', 2);
        $segundo = $this->criarCliente('Ana Souza', 3);

        $this->getJson('/api/clientes', $headers)
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $primeiro->id)
            ->assertJsonPath('data.1.id', $segundo->id)
            ->assertJsonPath('data.2.id', $carlos->id);
    }

    /**
     * Verifica a busca parcial sem distinção de maiúsculas.
     */
    public function test_buscar_cliente_por_nome(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Pedro Silva', 1);
        $this->criarCliente('Joao Santos', 2);
        $this->criarCliente('Pedro Almeida', 3);

        $this->getJson(
            '/api/clientes?busca=pedro',
            $headers
        )->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.nome', 'Pedro Almeida')
            ->assertJsonPath('data.1.nome', 'Pedro Silva');
    }

    /**
     * Verifica a busca exata pelo identificador.
     */
    public function test_buscar_cliente_por_id(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Pedro Silva', 1);
        $cliente = $this->criarCliente('Lucas Almeida', 2);

        $this->getJson(
            "/api/clientes?busca={$cliente->id}",
            $headers
        )->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $cliente->id)
            ->assertJsonPath('data.0.nome', $cliente->nome);
    }

    /**
     * Verifica uma busca sem registros correspondentes.
     */
    public function test_busca_sem_resultados(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Pedro Silva', 1);

        $this->getJson(
            '/api/clientes?busca=Inexistente',
            $headers
        )->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0);
    }

    /**
     * Verifica a combinação de busca e paginação.
     */
    public function test_combinar_busca_e_paginacao(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Pedro Silva', 1);
        $this->criarCliente('Pedro Almeida', 2);
        $this->criarCliente('Pedro Costa', 3);
        $this->criarCliente('Lucas Souza', 4);

        $response = $this->getJson(
            '/api/clientes?busca=Pedro&per_page=1&page=2',
            $headers
        )->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.nome', 'Pedro Costa');

        $this->assertStringContainsString(
            'busca=Pedro',
            $response->json('next_page_url')
        );

        $this->assertStringContainsString(
            'per_page=1',
            $response->json('next_page_url')
        );
    }

    /**
     * Verifica uma página superior à última disponível.
     */
    public function test_pagina_sem_registros(): void
    {
        $headers = $this->autenticarAdministrador();

        $this->criarCliente('Pedro Silva', 1);

        $this->getJson(
            '/api/clientes?page=2',
            $headers
        )->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 1)
            ->assertJsonPath('total', 1);
    }

    /**
     * Define os parâmetros inválidos de listagem.
     */
    public static function parametrosInvalidos(): array
    {
        return [
            'pagina zero' => ['page=0', 'page'],

            'pagina textual' => ['page=abc', 'page'],

            'pagina acima do limite' => [
                'page=1000001', 'page',
            ],

            'quantidade zero' => [
                'per_page=0', 'per_page',
            ],

            'quantidade acima do limite' => [
                'per_page=101', 'per_page',
            ],

            'quantidade decimal' => [
                'per_page=1.5', 'per_page',
            ],

            'busca como array' => [
                'busca%5B%5D=Pedro', 'busca',
            ],

            'busca muito extensa' => [
                'busca='.str_repeat('a', 101),
                'busca',
            ],
        ];
    }

    /**
     * Verifica a rejeição de parâmetros inválidos.
     */
    #[DataProvider('parametrosInvalidos')]
    public function test_rejeitar_parametros_invalidos(
        string $parametros,
        string $campo
    ): void {
        $headers = $this->autenticarAdministrador();

        $this->getJson(
            '/api/clientes?'.$parametros,
            $headers
        )->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
    }
}