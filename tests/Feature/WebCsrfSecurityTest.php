<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebCsrfSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->habilitarVerificacaoCsrf();
    }

    /**
     * Ativa a verificação real do CSRF somente nestes testes.
     */
    private function habilitarVerificacaoCsrf(): void
    {
        $middleware = new class(
            $this->app,
            $this->app->make(Encrypter::class)
        ) extends PreventRequestForgery {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $this->app->instance(
            PreventRequestForgery::class,
            $middleware
        );
    }

    /**
     * Cria um token CSRF na sessão de testes.
     */
    private function criarTokenCsrf(): string
    {
        $token = Str::random(40);

        $this->withSession([
            '_token' => $token,
        ]);

        return $token;
    }

    /**
     * Rejeita a autenticação sem token CSRF.
     */
    public function test_rejeitar_login_sem_token(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->criarTokenCsrf();

        $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertStatus(419);

        $this->assertGuest('web');
    }

    /**
     * Rejeita a autenticação com token incorreto.
     */
    public function test_rejeitar_login_com_token_invalido(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->criarTokenCsrf();

        $this->post(route('web.login.store'), [
            '_token' => 'token-invalido',
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertStatus(419);

        $this->assertGuest('web');
    }

    /**
     * Permite a autenticação com token válido.
     */
    public function test_permitir_login_com_token_valido(): void
    {
        $usuario = User::factory()->admin()->create();

        $token = $this->criarTokenCsrf();

        $this->post(route('web.login.store'), [
            '_token' => $token,
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('web.painel'));

        $this->assertAuthenticatedAs($usuario, 'web');
    }

    /**
     * Impede o encerramento indevido da sessão.
     */
    public function test_rejeitar_logout_sem_token(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web');

        $this->criarTokenCsrf();

        $this->post(route('web.logout'))
            ->assertStatus(419);

        $this->assertAuthenticatedAs($usuario, 'web');
    }

    /**
     * Permite o encerramento autorizado da sessão.
     */
    public function test_permitir_logout_com_token_valido(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web');

        $token = $this->criarTokenCsrf();

        $this->post(route('web.logout'), [
            '_token' => $token,
        ])->assertRedirect(route('web.login'));

        $this->assertGuest('web');
    }

    /**
     * Impede o cadastro de clientes sem token CSRF.
     */
    public function test_rejeitar_cadastro_sem_token(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web');

        $this->criarTokenCsrf();

        $this->post(route('web.clientes.store'), [
            'nome' => 'Cliente Teste CSRF',
            'email' => 'csrf@example.com',
            'telefone' => '19999990001',
            'data_nascimento' => '1995-05-10',
        ])->assertStatus(419);

        $this->assertDatabaseCount('clientes', 0);
    }
}