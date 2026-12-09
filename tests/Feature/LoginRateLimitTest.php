<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'usuario@example.com';

    private const PASSWORD = 'SenhaFicticia2026!';

    /**
     * Cria um usuário fictício para os testes.
     */
    private function criarUsuario(): User
    {
        return User::factory()->create([
            'email' => self::EMAIL,
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /**
     * Realiza cinco tentativas de login inválidas.
     */
    private function esgotarLimite(): void
    {
        for ($tentativa = 1; $tentativa <= 5; $tentativa++) {
            $this->postJson('/api/login', [
                'email' => self::EMAIL,
                'password' => 'SenhaIncorreta',
            ])->assertUnauthorized();
        }
    }

    /**
     * Verifica o bloqueio após cinco tentativas.
     */
    public function test_bloqueia_sexta_tentativa(): void
    {
        $this->criarUsuario();

        $this->esgotarLimite();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => 'SenhaIncorreta',
        ])->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Impede o login durante o bloqueio,
     * mesmo com credenciais válidas.
     */
    public function test_credenciais_validas_durante_bloqueio(): void
    {
        $this->criarUsuario();

        $this->esgotarLimite();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertStatus(429)
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Verifica o limite ao utilizar outro e-mail
     * a partir da mesma origem.
     */
    public function test_limite_permanece_ao_alterar_email(): void
    {
        $this->criarUsuario();

        $this->esgotarLimite();

        $this->postJson('/api/login', [
            'email' => 'outro@example.com',
            'password' => 'SenhaIncorreta',
        ])->assertStatus(429);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Permite novamente o login após o bloqueio.
     */
    public function test_login_permitido_apos_expiracao_do_limite(): void
    {
        $this->criarUsuario();

        $this->esgotarLimite();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertStatus(429);

        $this->travel(61)->seconds();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertOk()
            ->assertJsonPath(
                'message',
                'Login realizado com sucesso.'
            )
            ->assertJsonStructure(['token']);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->travelBack();
    }

    /**
 * Verifica a proteção individual da conta
 * utilizando origens simuladas no ambiente de testes.
 */
public function test_limite_individual_por_conta(): void
    {
    $this->criarUsuario();

    foreach (['192.0.2.10', '192.0.2.20'] as $ip) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip]);
        $this->esgotarLimite();
    }

    $this->withServerVariables([
        'REMOTE_ADDR' => '192.0.2.30',
    ]);

    $this->postJson('/api/login', [
        'email' => self::EMAIL,
        'password' => self::PASSWORD,
    ])->assertStatus(429)
        ->assertJsonMissingPath('token');

    $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}