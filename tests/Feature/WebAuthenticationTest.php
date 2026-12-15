<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Permite testar as views sem depender do build do Vite.
        $this->withoutVite();
    }

    /**
     * Verifica a renderização da tela de login.
     */
    public function test_exibir_tela_de_login(): void
    {
        $this->get(route('web.login'))
            ->assertOk()
            ->assertViewIs('web.auth.login')
            ->assertSee('Navalha Clássica')
            ->assertSee('Acesse sua conta');
    }

    /**
     * Impede visitantes de acessarem o painel.
     */
    public function test_proteger_painel_contra_visitantes(): void
    {
        $this->get(route('web.painel'))
            ->assertRedirect(route('web.login'));

        $this->assertGuest('web');
    }

    /**
     * Autentica um administrador com credenciais válidas.
     */
    public function test_login_com_credenciais_validas(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('web.painel'));

        $this->assertAuthenticatedAs($usuario, 'web');
    }

    /**
     * Rejeita uma senha incorreta.
     */
    public function test_rejeitar_senha_incorreta(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->from(route('web.login'))
            ->post(route('web.login.store'), [
                'email' => $usuario->email,
                'password' => 'senha-incorreta',
            ])
            ->assertRedirect(route('web.login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest('web');
    }

    /**
     * Rejeita credenciais de um usuário inexistente.
     */
    public function test_rejeitar_usuario_inexistente(): void
    {
        $this->from(route('web.login'))
            ->post(route('web.login.store'), [
                'email' => 'inexistente@example.com',
                'password' => 'password',
            ])
            ->assertRedirect(route('web.login'))
            ->assertSessionHasErrors([
                'email' => 'E-mail ou senha incorretos.',
            ]);

        $this->assertGuest('web');
    }

    /**
     * Valida os campos obrigatórios.
     */
    public function test_validar_campos_obrigatorios(): void
    {
        $this->from(route('web.login'))
            ->post(route('web.login.store'), [])
            ->assertRedirect(route('web.login'))
            ->assertSessionHasErrors([
                'email',
                'password',
            ]);

        $this->assertGuest('web');
    }

    /**
     * Permite que o administrador acesse o painel.
     */
    public function test_administrador_acessar_painel(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertViewIs('web.painel')
            ->assertSee($usuario->name);
    }

    /**
     * Permite que o recepcionista acesse o painel.
     */
    public function test_recepcionista_acessar_painel(): void
    {
        $usuario = User::factory()->recepcionista()->create();

        $this->actingAs($usuario, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertSee($usuario->name);
    }

    /**
     * Permite que o barbeiro acesse o painel.
     */
    public function test_barbeiro_acessar_painel(): void
    {
        $usuario = User::factory()->barbeiro()->create();

        $this->actingAs($usuario, 'web')
            ->get(route('web.painel'))
            ->assertOk()
            ->assertSee($usuario->name);
    }

    /**
     * Impede usuários autenticados de retornarem ao login.
     */
    public function test_usuario_autenticado_redirecionado_ao_painel(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web')
            ->get(route('web.login'))
            ->assertRedirect(route('web.painel'));
    }

    /**
     * Encerra a autenticação do usuário.
     */
    public function test_logout_encerrar_autenticacao(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web')
            ->post(route('web.logout'))
            ->assertRedirect(route('web.login'));

        $this->assertGuest('web');
    }

    /**
     * Impede o acesso ao logout pelo método GET.
     */
    public function test_logout_nao_permitir_metodo_get(): void
    {
        $usuario = User::factory()->admin()->create();

        $this->actingAs($usuario, 'web')
            ->get(route('web.logout'))
            ->assertStatus(405);

        $this->assertAuthenticatedAs($usuario, 'web');
    }
}