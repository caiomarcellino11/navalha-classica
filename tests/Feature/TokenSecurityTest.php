<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SenhaFicticia2026!';

    /**
     * Cria um usuário fictício.
     */
    private function criarUsuario(): User
    {
        return User::factory()->create([
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /**
     * Realiza o login e retorna o token emitido pela API.
     */
    private function autenticar(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk();

        return $response->json('token');
    }

    /**
     * Prepara os cabeçalhos de autenticação.
     */
    private function cabecalhos(string $token): array
    {
        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Verifica o armazenamento seguro do token.
     */
    public function test_token_armazenado_com_hash(): void
    {
        $user = $this->criarUsuario();

        $token = $this->autenticar($user);

        [$id, $tokenPuro] = explode('|', $token, 2);

        $registro = $user->tokens()->findOrFail($id);

        $this->assertNotSame($tokenPuro, $registro->token);

        $this->assertSame(
            hash('sha256', $tokenPuro),
            $registro->token
        );
    }

    /**
     * Verifica a expiração de oito horas.
     */
    public function test_token_possui_expiracao_de_oito_horas(): void
    {
        $this->travelTo(now()->startOfSecond());

        $user = $this->criarUsuario();

        $this->autenticar($user);

        $registro = $user->tokens()->sole();

        $this->assertNotNull($registro->expires_at);

        $this->assertSame(
            now()->addHours(8)->timestamp,
            $registro->expires_at->timestamp
        );

        $this->travelBack();
    }

    /**
     * Permite o acesso com um token válido.
     */
    public function test_token_valido_permite_acesso(): void
    {
        $user = $this->criarUsuario();

        $token = $this->autenticar($user);

        $this->getJson('/api/user', $this->cabecalhos($token))
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    /**
     * Bloqueia o acesso com um token inválido.
     */
    public function test_token_invalido_e_rejeitado(): void
    {
        $this->getJson(
            '/api/user',
            $this->cabecalhos('token-invalido')
        )->assertUnauthorized();
    }

    /**
     * Bloqueia o acesso sem autenticação.
     */
    public function test_acesso_sem_token_e_rejeitado(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized();
    }

    /**
     * Impede a utilização de tokens expirados.
     */
    public function test_token_expirado_e_rejeitado(): void
    {
        $user = $this->criarUsuario();

        $token = $this->autenticar($user);

        $this->travel(9)->hours();

        $this->getJson('/api/user', $this->cabecalhos($token))
            ->assertUnauthorized();

        $this->travelBack();
    }

    /**
     * Verifica a revogação do token durante o logout.
     */
    public function test_logout_revoga_token_atual(): void
    {
        $user = $this->criarUsuario();

        $token = $this->autenticar($user);

        [$id] = explode('|', $token, 2);

        $this->postJson('/api/logout', [], $this->cabecalhos($token))
            ->assertOk()
            ->assertJsonPath('message', 'Logout realizado com sucesso.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => (int) $id,
        ]);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user', $this->cabecalhos($token))
            ->assertUnauthorized();
    }

    /**
     * Garante que o logout preserve os demais tokens.
     */
    public function test_logout_preserva_outros_tokens(): void
    {
        $user = $this->criarUsuario();

        $tokenAtual = $this->autenticar($user);

        $outroToken = $user->createToken(
            'outro-dispositivo',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        [$outroId] = explode('|', $outroToken, 2);

        $this->postJson('/api/logout', [], $this->cabecalhos($tokenAtual))
            ->assertOk();

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => (int) $outroId,
            'tokenable_id' => $user->id,
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user', $this->cabecalhos($outroToken))
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }
}