<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class WebSessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Mantém o cookie da sessão entre as requisições.
     */
    private function manterCookieSessao(): void
    {
        $this->withCookie(
            (string) config('session.cookie'),
            session()->getId()
        );
    }

    /**
     * Autentica um administrador fictício.
     */
    private function autenticarAdministrador(): User
    {
        $usuario = User::factory()->admin()->create();

        $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('web.painel'));

        $this->assertAuthenticatedAs($usuario, 'web');

        $this->manterCookieSessao();

        return $usuario;
    }

    /**
     * Verifica a renovação da sessão e do token CSRF no login.
     */
    public function test_renovar_sessao_apos_login(): void
    {
        $this->get(route('web.login'))->assertOk();

        $sessaoAnterior = session()->getId();
        $tokenAnterior = session()->token();

        $handler = session()->getHandler();

        $this->assertNotEmpty($sessaoAnterior);
        $this->assertNotEmpty($tokenAnterior);
        $this->assertNotEmpty(
            $handler->read($sessaoAnterior)
        );

        $this->manterCookieSessao();

        $this->autenticarAdministrador();

        $this->assertNotSame(
            $sessaoAnterior,
            session()->getId()
        );

        $this->assertNotSame(
            $tokenAnterior,
            session()->token()
        );

        $this->assertEmpty(
            $handler->read($sessaoAnterior)
        );
    }

    /**
     * Verifica a invalidação da sessão e a renovação do CSRF.
     */
    public function test_invalidar_sessao_apos_logout(): void
    {
        $this->autenticarAdministrador();

        $this->withSession([
            'marcador_teste' => 'sessao-autenticada',
        ]);

        session()->save();

        $sessaoAnterior = session()->getId();
        $tokenAnterior = session()->token();

        $handler = session()->getHandler();

        $this->assertNotEmpty(
            $handler->read($sessaoAnterior)
        );

        $this->assertSame(
            'sessao-autenticada',
            session()->get('marcador_teste')
        );

        $this->post(route('web.logout'))
            ->assertRedirect(route('web.login'))
            ->assertSessionMissing('marcador_teste');

        $this->assertGuest('web');

        $this->assertNotSame(
            $sessaoAnterior,
            session()->getId()
        );

        $this->assertNotSame(
            $tokenAnterior,
            session()->token()
        );

        $this->assertEmpty(
            $handler->read($sessaoAnterior)
        );
    }

    /**
     * Impede o acesso às páginas privadas após o logout.
     */
    public function test_bloquear_acesso_apos_logout(): void
    {
        $this->autenticarAdministrador();

        $this->get(route('web.painel'))
            ->assertOk();

        $this->manterCookieSessao();

        $this->post(route('web.logout'))
            ->assertRedirect(route('web.login'));

        $this->assertGuest('web');

        $this->manterCookieSessao();

        // Reinicia os guards para simular uma nova requisição.
        Auth::forgetGuards();

        $this->get(route('web.painel'))
            ->assertRedirect(route('web.login'));

        $this->assertGuest('web');
    }
}