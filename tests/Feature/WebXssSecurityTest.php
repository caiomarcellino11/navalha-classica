<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebXssSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->actingAs(
            User::factory()->admin()->create(),
            'web'
        );
    }

    /**
     * Verifica se o conteúdo foi escapado corretamente.
     */
    private function verificarEscape(
        TestResponse $resposta,
        string $conteudo
    ): void {
        $resposta->assertSee($conteudo, true);

        $resposta->assertDontSee($conteudo, false);
    }

    /**
     * Protege os dados exibidos nas páginas de clientes.
     */
    public function test_escapar_dados_do_cliente(): void
    {
        $nome = '<b>Cliente de teste</b>';
        $observacoes = '<i>Observacao de teste</i>';

        $cliente = Cliente::factory()->create([
            'nome' => $nome,
            'observacoes' => $observacoes,
        ]);

        $listagem = $this->get(
            route('web.clientes.index')
        )->assertOk();

        $this->verificarEscape(
            $listagem,
            $nome
        );

        $detalhes = $this->get(
            route('web.clientes.show', $cliente)
        )->assertOk();

        $this->verificarEscape(
            $detalhes,
            $nome
        );

        $this->verificarEscape(
            $detalhes,
            $observacoes
        );
    }

    /**
     * Protege o nome e a descrição dos itens do catálogo.
     */
    public function test_escapar_dados_do_catalogo(): void
    {
        $nome = '<b>Produto de teste</b>';
        $descricao = '<i>Descricao de teste</i>';

        $item = ItemCatalogo::factory()->create([
            'nome' => $nome,
            'descricao' => $descricao,
        ]);

        $resposta = $this->get(
            route('web.catalogo.show', $item)
        )->assertOk();

        $this->verificarEscape(
            $resposta,
            $nome
        );

        $this->verificarEscape(
            $resposta,
            $descricao
        );
    }

    /**
     * Protege as mensagens de sucesso e erro da sessão.
     */
    public function test_escapar_mensagens_da_sessao(): void
    {
        $sucesso = '<b>Mensagem de sucesso</b>';
        $erro = '<i>Mensagem de erro</i>';

        $resposta = $this->withSession([
            'success' => $sucesso,
            'error' => $erro,
        ])->get(
            route('web.painel')
        )->assertOk();

        $this->verificarEscape(
            $resposta,
            $sucesso
        );

        $this->verificarEscape(
            $resposta,
            $erro
        );
    }

    /**
     * Protege os valores anteriores e erros dos formulários.
     */
    public function test_escapar_dados_do_formulario(): void
    {
        $nome = '<b>Nome de teste</b>';
        $mensagem = '<i>Mensagem de validacao</i>';

        $erros = new ViewErrorBag();

        $erros->put(
            'default',
            new MessageBag([
                'nome' => [$mensagem],
            ])
        );

        $this->withSession([
            '_old_input' => [
                'nome' => $nome,
            ],
            'errors' => $erros,
        ]);

        // Persiste os dados utilizando a serialização da sessão.
        session()->save();

        // Mantém a mesma sessão durante a requisição.
        $this->withCookie(
            (string) config('session.cookie'),
            session()->getId()
        );

        $resposta = $this->get(
            route('web.clientes.create')
        )->assertOk();

        $this->verificarEscape(
            $resposta,
            $nome
        );

        $this->verificarEscape(
            $resposta,
            $mensagem
        );
    }
}