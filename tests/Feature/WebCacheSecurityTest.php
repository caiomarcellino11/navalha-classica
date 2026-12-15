<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebCacheSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Verifica as diretivas de proteção contra cache.
     */
    private function verificarProtecao(
        TestResponse $resposta
    ): void {
        $headers = $resposta->baseResponse->headers;

        $this->assertTrue(
            $headers->hasCacheControlDirective('no-store')
        );

        $this->assertTrue(
            $headers->hasCacheControlDirective('private')
        );
    }

    /**
     * Protege a página institucional e o formulário de login.
     */
    public function test_proteger_paginas_publicas(): void
    {
        $this->verificarProtecao(
            $this->get(route('web.home'))
                ->assertOk()
        );

        $this->verificarProtecao(
            $this->get(route('web.login'))
                ->assertOk()
        );
    }

    /**
     * Protege a resposta de autenticação bem-sucedida.
     */
    public function test_proteger_resposta_de_login(): void
    {
        $usuario = User::factory()->admin()->create();

        $resposta = $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $resposta->assertRedirect(route('web.painel'));

        $this->assertAuthenticatedAs($usuario, 'web');

        $this->verificarProtecao($resposta);
    }

    /**
     * Protege a resposta de autenticação inválida.
     */
    public function test_proteger_login_invalido(): void
    {
        $resposta = $this->from(route('web.login'))
            ->post(route('web.login.store'), [
                'email' => 'inexistente@example.com',
                'password' => 'senha-incorreta',
            ]);

        $resposta
            ->assertRedirect(route('web.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');

        $this->verificarProtecao($resposta);
    }

    /**
     * Protege as páginas administrativas.
     */
    public function test_proteger_paginas_administrativas(): void
    {
        $this->actingAs(
            User::factory()->admin()->create(),
            'web'
        );

        $rotas = [
            'web.painel',
            'web.clientes.index',
            'web.catalogo.index',
            'web.agendamentos.index',
        ];

        foreach ($rotas as $rota) {
            $resposta = $this->get(route($rota));

            $resposta->assertOk();

            $this->verificarProtecao($resposta);
        }
    }

    /**
     * Protege a resposta de encerramento da sessão.
     */
    public function test_proteger_resposta_de_logout(): void
    {
        $this->actingAs(
            User::factory()->admin()->create(),
            'web'
        );

        $resposta = $this->post(route('web.logout'));

        $resposta->assertRedirect(route('web.login'));

        $this->assertGuest('web');

        $this->verificarProtecao($resposta);
    }

    /**
     * Protege o redirecionamento de visitantes.
     */
    public function test_proteger_redirecionamento(): void
    {
        $resposta = $this->get(route('web.painel'));

        $resposta->assertRedirect(route('web.login'));

        $this->assertGuest('web');

        $this->verificarProtecao($resposta);
    }
}