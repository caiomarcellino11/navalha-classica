<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ClienteResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Atributos autorizados nas respostas da API.
     */
    private const CAMPOS_PERMITIDOS = [
        'id',
        'nome',
        'telefone',
        'email',
        'data_nascimento',
        'observacoes',
        'created_at',
        'updated_at',
    ];

    /**
     * Cria um administrador autenticado.
     */
    private function autenticarAdministrador(): array
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        $token = $usuario->createToken(
            'teste-resource',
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
     * Cria um cliente no banco isolado.
     */
    private function criarCliente(): Cliente
    {
        return Cliente::create($this->dadosCliente());
    }

    /**
     * Verifica se somente os campos permitidos foram retornados.
     */
    private function verificarCampos(array $dados): void
    {
        $this->assertEqualsCanonicalizing(
            self::CAMPOS_PERMITIDOS,
            array_keys($dados)
        );
    }

    /**
     * Verifica os atributos retornados na listagem.
     */
    public function test_listagem_retorna_apenas_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $cliente = $this->criarCliente();

        $response = $this->getJson('/api/clientes', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cliente->id);

        $this->verificarCampos(
            $response->json('data.0')
        );
    }

    /**
     * Verifica os atributos retornados na consulta individual.
     */
    public function test_consulta_retorna_apenas_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $cliente = $this->criarCliente();

        $response = $this->getJson(
            "/api/clientes/{$cliente->id}",
            $headers
        )->assertOk()
            ->assertJsonPath('id', $cliente->id);

        $this->verificarCampos($response->json());
    }

    /**
     * Verifica os atributos retornados após o cadastro.
     */
    public function test_cadastro_retorna_apenas_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();

        $response = $this->postJson(
            '/api/clientes',
            $this->dadosCliente(),
            $headers
        )->assertCreated()
            ->assertJsonPath('cliente.nome', 'Pedro Silva');

        $this->verificarCampos(
            $response->json('cliente')
        );
    }

    /**
     * Verifica os atributos retornados após a atualização.
     */
    public function test_atualizacao_retorna_apenas_campos_permitidos(): void
    {
        $headers = $this->autenticarAdministrador();
        $cliente = $this->criarCliente();

        $dados = array_merge($this->dadosCliente(), [
            'nome' => 'Pedro Silva Atualizado',
        ]);

        $response = $this->patchJson(
            "/api/clientes/{$cliente->id}",
            $dados,
            $headers
        )->assertOk()
            ->assertJsonPath(
                'cliente.nome',
                'Pedro Silva Atualizado'
            );

        $this->verificarCampos(
            $response->json('cliente')
        );
    }

    /**
     * Garante que atributos internos não sejam expostos.
     */
    public function test_resource_nao_expoe_atributos_internos(): void
    {
        $cliente = new Cliente($this->dadosCliente());

        $cliente->forceFill([
            'id' => 1,
            'campo_interno' => 'Informação interna fictícia.',
            'codigo_privado' => 'codigo-ficticio',
        ]);

        $request = Request::create('/api/clientes/1', 'GET');

        $dados = (new ClienteResource($cliente))
            ->resolve($request);

        $this->verificarCampos($dados);

        $this->assertArrayNotHasKey('campo_interno', $dados);
        $this->assertArrayNotHasKey('codigo_privado', $dados);
        $this->assertSame('Pedro Silva', $dados['nome']);
        $this->assertSame(1, $dados['id']);
    }
}