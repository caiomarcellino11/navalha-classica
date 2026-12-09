<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrivilegeEscalationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SenhaFicticia2026!';

    /**
     * Garante que campos administrativos não sejam
     * preenchíveis por atribuição em massa.
     */
    public function test_campos_administrativos_protegidos(): void
    {
        $user = new User();

        $this->assertFalse($user->isFillable('role'));
        $this->assertFalse($user->isFillable('id'));
        $this->assertFalse($user->isFillable('email_verified_at'));

        $this->assertTrue($user->isFillable('name'));
        $this->assertTrue($user->isFillable('email'));
        $this->assertTrue($user->isFillable('password'));
    }

    /**
     * Garante que campos adicionais enviados durante
     * o login não modifiquem as permissões do usuário.
     */
    public function test_login_nao_altera_perfil(): void
    {
        $user = User::factory()->create([
            'role' => 'barbeiro',
            'password' => Hash::make(self::PASSWORD),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
            'role' => 'admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'barbeiro',
        ]);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/clientes', [
            'Authorization' => 'Bearer '.$response->json('token'),
        ])->assertForbidden();
    }
}