<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebLoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Bloqueia a sexta tentativa de autenticação pelo mesmo IP.
     */
    public function test_bloquear_sexta_tentativa(): void
    {
        $usuario = User::factory()->admin()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('web.login'))
                ->post(route('web.login.store'), [
                    'email' => $usuario->email,
                    'password' => 'senha-incorreta',
                ])
                ->assertRedirect(route('web.login'))
                ->assertSessionHasErrors('email');
        }

        $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'senha-incorreta',
        ])
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        $this->assertGuest('web');
    }

    /**
     * Mantém o bloqueio mesmo quando as credenciais são válidas.
     */
    public function test_bloquear_credenciais_validas(): void
    {
        $usuario = User::factory()->admin()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('web.login.store'), [
                'email' => $usuario->email,
                'password' => 'senha-incorreta',
            ])->assertRedirect();
        }

        $this->post(route('web.login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertStatus(429);

        $this->assertGuest('web');
    }

    /**
     * Mantém a proteção por IP ao alterar o e-mail.
     */
    public function test_manter_limite_ao_alterar_email(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('web.login.store'), [
                'email' => "usuario{$i}@example.com",
                'password' => 'senha-incorreta',
            ])->assertRedirect();
        }

        $this->post(route('web.login.store'), [
            'email' => 'outro@example.com',
            'password' => 'senha-incorreta',
        ])->assertStatus(429);

        $this->assertGuest('web');
    }

    /**
     * Permite autenticação após a expiração do bloqueio.
     */
    public function test_permitir_login_apos_expiracao(): void
    {
        $usuario = User::factory()->admin()->create();

        $dados = [
            'email' => $usuario->email,
            'password' => 'senha-incorreta',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(
                route('web.login.store'),
                $dados
            )->assertRedirect();
        }

        $this->post(
            route('web.login.store'),
            $dados
        )->assertStatus(429);

        $this->travel(61)->seconds();

        try {
            $this->post(route('web.login.store'), [
                'email' => $usuario->email,
                'password' => 'password',
            ])->assertRedirect(route('web.painel'));

            $this->assertAuthenticatedAs(
                $usuario,
                'web'
            );
        } finally {
            $this->travelBack();
        }
    }

    /**
     * Protege a mesma conta em diferentes IPs simulados.
     */
    public function test_limite_individual_por_conta(): void
    {
        $usuario = User::factory()->admin()->create();

        $dados = [
            'email' => $usuario->email,
            'password' => 'senha-incorreta',
        ];

        $enderecos = [
            '192.0.2.10',
            '192.0.2.20',
        ];

        foreach ($enderecos as $ip) {
            $this->withServerVariables([
                'REMOTE_ADDR' => $ip,
            ]);

            for ($i = 0; $i < 5; $i++) {
                $this->post(
                    route('web.login.store'),
                    $dados
                )->assertRedirect();
            }
        }

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.30',
        ])->post(
            route('web.login.store'),
            $dados
        )->assertStatus(429);

        $this->assertGuest('web');
    }

    /**
     * Verifica o compartilhamento do limite entre Web e API.
     */
    public function test_compartilhar_limite_com_api(): void
    {
        $usuario = User::factory()->admin()->create();

        $dados = [
            'email' => $usuario->email,
            'password' => 'senha-incorreta',
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->post(
                route('web.login.store'),
                $dados
            )->assertRedirect();
        }

        for ($i = 0; $i < 2; $i++) {
            $this->postJson(
                '/api/login',
                $dados
            )->assertUnauthorized();
        }

        $this->post(
            route('web.login.store'),
            $dados
        )->assertStatus(429);

        $this->assertGuest('web');
    }
}