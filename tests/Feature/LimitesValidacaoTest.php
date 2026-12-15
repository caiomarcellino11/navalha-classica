<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LimitesValidacaoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cenários de validação pela API e pela interface Web.
     */
    public static function cenarios(): array
    {
        return [
            'API aceita limite' => ['api', true],
            'API rejeita excesso' => ['api', false],
            'Web aceita limite' => ['web', true],
            'Web rejeita excesso' => ['web', false],
        ];
    }

    /**
     * Autentica o administrador no canal correspondente.
     */
    private function autenticar(string $canal): void
    {
        $usuario = User::factory()->create([
            'role' => 'admin',
        ]);

        if ($canal === 'api') {
            $token = $usuario->createToken(
                'teste-limites',
                ['*'],
                now()->addHours(8)
            )->plainTextToken;

            $this->withToken($token);

            return;
        }

        $this->actingAs($usuario, 'web');
        $this->withoutVite();
    }

    /**
     * Retorna dados válidos de um serviço.
     */
    private function dadosServico(int $duracao = 45): array
    {
        return [
            'nome' => 'Serviço de teste',
            'descricao' => 'Serviço fictício para validação.',
            'tipo' => 'servico',
            'categoria' => 'Cortes',
            'preco' => '40.00',
            'status' => 'ativo',
            'estoque' => null,
            'duracao_minutos' => $duracao,
        ];
    }

    /**
     * Retorna dados válidos de um cliente.
     */
    private function dadosCliente(): array
    {
        return [
            'nome' => 'Cliente de teste',
            'telefone' => '19900000001',
            'email' => 'cliente@example.com',
            'data_nascimento' => '2000-05-15',
            'observacoes' => 'Observação inicial.',
        ];
    }

    /**
     * Envia a requisição pelo canal selecionado.
     */
    private function enviar(
        string $canal,
        string $metodo,
        string $rota,
        array $dados
    ): TestResponse {
        if ($canal === 'api') {
            return $this->json(
                $metodo,
                '/api'.$rota,
                $dados
            );
        }

        return $this->call($metodo, $rota, $dados);
    }

    /**
     * Verifica a resposta de acordo com o cenário.
     */
    private function verificarResposta(
        TestResponse $resposta,
        string $canal,
        bool $valido,
        string $campo,
        int $status = 200
    ): void {
        if ($canal === 'api') {
            if ($valido) {
                $resposta->assertStatus($status);
            } else {
                $resposta->assertUnprocessable()
                    ->assertJsonValidationErrors([$campo]);
            }

            return;
        }

        $resposta->assertRedirect();

        if ($valido) {
            $resposta->assertSessionDoesntHaveErrors();
        } else {
            $resposta->assertSessionHasErrors([$campo]);
        }
    }

    /**
     * Verifica o limite de duração no cadastro.
     */
    #[DataProvider('cenarios')]
    public function test_limite_duracao_cadastro(
        string $canal,
        bool $valido
    ): void {
        $this->autenticar($canal);
        $duracao = $valido ? 720 : 721;

        $resposta = $this->enviar(
            $canal,
            'POST',
            '/catalogo',
            $this->dadosServico($duracao)
        );

        $this->verificarResposta(
            $resposta, $canal, $valido,
            'duracao_minutos', 201
        );

        $this->assertDatabaseCount(
            'catalogo_itens', $valido ? 1 : 0
        );

        if ($valido) {
            $this->assertDatabaseHas('catalogo_itens', [
                'duracao_minutos' => 720,
            ]);
        }
    }

    /**
     * Verifica o limite de duração na atualização.
     */
    #[DataProvider('cenarios')]
    public function test_limite_duracao_atualizacao(
        string $canal,
        bool $valido
    ): void {
        $this->autenticar($canal);

        $item = ItemCatalogo::create($this->dadosServico());
        $dados = $this->dadosServico($valido ? 720 : 721);

        if ($canal === 'web') {
            $dados['estoque_original'] = null;
        }

        $resposta = $this->enviar(
            $canal,
            $canal === 'api' ? 'PATCH' : 'PUT',
            "/catalogo/{$item->id}",
            $dados
        );

        $this->verificarResposta(
            $resposta, $canal, $valido, 'duracao_minutos'
        );

        $this->assertDatabaseHas('catalogo_itens', [
            'id' => $item->id,
            'duracao_minutos' => $valido ? 720 : 45,
        ]);
    }

    /**
     * Verifica o limite de observações no cadastro.
     */
    #[DataProvider('cenarios')]
    public function test_limite_observacoes_cadastro(
        string $canal,
        bool $valido
    ): void {
        $this->autenticar($canal);

        $dados = $this->dadosCliente();
        $dados['observacoes'] = str_repeat(
            'a', $valido ? 2000 : 2001
        );

        $resposta = $this->enviar(
            $canal, 'POST', '/clientes', $dados
        );

        $this->verificarResposta(
            $resposta, $canal, $valido, 'observacoes', 201
        );

        $this->assertDatabaseCount(
            'clientes', $valido ? 1 : 0
        );

        if ($valido) {
            $this->assertDatabaseHas('clientes', [
                'observacoes' => $dados['observacoes'],
            ]);
        }
    }

    /**
     * Verifica o limite de observações na atualização.
     */
    #[DataProvider('cenarios')]
    public function test_limite_observacoes_atualizacao(
        string $canal,
        bool $valido
    ): void {
        $this->autenticar($canal);

        $cliente = Cliente::create($this->dadosCliente());
        $dados = $this->dadosCliente();

        $dados['observacoes'] = str_repeat(
            'a', $valido ? 2000 : 2001
        );

        $resposta = $this->enviar(
            $canal,
            $canal === 'api' ? 'PATCH' : 'PUT',
            "/clientes/{$cliente->id}",
            $dados
        );

        $this->verificarResposta(
            $resposta, $canal, $valido, 'observacoes'
        );

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'observacoes' => $valido
                ? $dados['observacoes']
                : 'Observação inicial.',
        ]);
    }
}