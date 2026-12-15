<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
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
     * Verifica o login com credenciais válidas.
     */
    public function test_login_com_credenciais_validas(): void
    {
        $user = $this->criarUsuario();

        $response = $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login realizado com sucesso.')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', self::EMAIL)
            ->assertJsonStructure([
                'message',
                'token_type',
                'token',
                'expires_at',
                'user' => ['id', 'name', 'email'],
            ]);
    }

    /**
     * Impede o login com uma senha incorreta.
     */
    public function test_login_com_senha_incorreta(): void
    {
        $this->criarUsuario();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => 'SenhaIncorreta',
        ])->assertUnauthorized()
            ->assertExactJson([
                'message' => 'E-mail ou senha incorretos.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Impede o login de um usuário inexistente.
     */
    public function test_login_com_email_inexistente(): void
    {
        $this->postJson('/api/login', [
            'email' => 'inexistente@example.com',
            'password' => self::PASSWORD,
        ])->assertUnauthorized()
            ->assertExactJson([
                'message' => 'E-mail ou senha incorretos.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Verifica a obrigatoriedade das credenciais.
     */
    public function test_login_sem_campos_obrigatorios(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);
    }

    /**
     * Impede o login com formato de e-mail inválido.
     */
    public function test_login_com_email_invalido(): void
    {
        $this->postJson('/api/login', [
            'email' => 'email-invalido',
            'password' => self::PASSWORD,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    /**
     * Garante que informações sensíveis não sejam retornadas.
     */
    public function test_login_nao_expoe_dados_sensiveis(): void
    {
        $this->criarUsuario();

        $this->postJson('/api/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertOk()
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
    }

    /**
 * Garante a verificação do hash mesmo quando
 * o usuário não existe no banco de dados.
 */
    public function test_verifica_hash_com_usuario_inexistente(): void
    {
    Hash::shouldReceive('check')
        ->once()
        ->with(
            self::PASSWORD,
            \Mockery::on(static fn ($hash): bool =>
                is_string($hash) &&
                password_get_info($hash)['algoName'] !== 'unknown'
            )
        )
        ->andReturn(false);

    $this->postJson('/api/login', [
        'email' => 'inexistente@example.com',
        'password' => self::PASSWORD,
    ])->assertUnauthorized()
        ->assertExactJson([
            'message' => 'E-mail ou senha incorretos.',
        ]);

    $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}