<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SenhaFicticia2026!';

    private const CAMPOS_PERMITIDOS = [
        'id',
        'name',
        'email',
        'role',
        'email_verified_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Cria um usuário fictício no banco isolado.
     */
    private function criarUsuario(): User
    {
        return User::factory()->create([
            'name' => 'Administrador de Teste',
            'email' => 'usuario@example.com',
            'password' => Hash::make(self::PASSWORD),
            'role' => 'admin',
        ]);
    }

    /**
     * Gera um token válido para autenticação.
     */
    private function autenticar(User $usuario): array
    {
        $token = $usuario->createToken(
            'teste-user-resource',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Verifica se somente os campos autorizados são retornados.
     */
    private function verificarCampos(array $dados): void
    {
        $this->assertEqualsCanonicalizing(
            self::CAMPOS_PERMITIDOS,
            array_keys($dados)
        );
    }

    /**
     * Preserva o contrato original da resposta de login.
     */
    public function test_login_retorna_apenas_campos_permitidos(): void
    {
        $usuario = $this->criarUsuario();

        $response = $this->postJson('/api/login', [
            'email' => $usuario->email,
            'password' => self::PASSWORD,
        ])->assertOk()
            ->assertJsonPath('user.id', $usuario->id)
            ->assertJsonPath('user.name', $usuario->name)
            ->assertJsonPath('user.email', $usuario->email);

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'email'],
            array_keys($response->json('user'))
        );

        $response->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
    }

    /**
     * Verifica os campos da consulta do usuário autenticado.
     */
    public function test_consulta_retorna_apenas_campos_permitidos(): void
    {
        $usuario = $this->criarUsuario();

        $response = $this->getJson(
            '/api/user',
            $this->autenticar($usuario)
        )->assertOk()
            ->assertJsonPath('id', $usuario->id)
            ->assertJsonPath('name', $usuario->name)
            ->assertJsonPath('email', $usuario->email)
            ->assertJsonPath('role', 'admin');

        $this->verificarCampos($response->json());

        $response->assertJsonMissingPath('password')
            ->assertJsonMissingPath('remember_token');
    }

    /**
     * Impede a exposição de atributos internos do Model.
     */
    public function test_resource_nao_expoe_atributos_internos(): void
    {
        $usuario = $this->criarUsuario();

        $usuario->forceFill([
            'remember_token' => 'token-ficticio',
            'campo_interno' => 'Informacao interna',
            'codigo_privado' => 'codigo-ficticio',
        ]);

        $request = Request::create('/api/user', 'GET');

        $dados = (new UserResource($usuario))
            ->resolve($request);

        $this->verificarCampos($dados);

        $this->assertArrayNotHasKey('password', $dados);
        $this->assertArrayNotHasKey('remember_token', $dados);
        $this->assertArrayNotHasKey('campo_interno', $dados);
        $this->assertArrayNotHasKey('codigo_privado', $dados);
        $this->assertSame($usuario->id, $dados['id']);
    }

    /**
     * Verifica a resposta de um usuário com e-mail não verificado.
     */
    public function test_email_nao_verificado_retorna_null(): void
    {
        $usuario = $this->criarUsuario();

        $usuario->forceFill([
            'email_verified_at' => null,
        ])->save();

        $response = $this->getJson(
            '/api/user',
            $this->autenticar($usuario)
        )->assertOk();

        $this->verificarCampos($response->json());

        $response->assertJsonPath('email_verified_at', null);
    }

    /**
     * Verifica a proteção contra armazenamento em cache do login.
     */
    public function test_login_possui_protecao_contra_cache(): void
    {
        $usuario = $this->criarUsuario();

        $response = $this->postJson('/api/login', [
            'email' => $usuario->email,
            'password' => self::PASSWORD,
        ])->assertOk();

        $this->assertTrue(
            $response->headers->hasCacheControlDirective('no-store')
        );
    }

    /**
     * Verifica a proteção contra cache dos dados do usuário.
     */
    public function test_consulta_possui_protecao_contra_cache(): void
    {
        $usuario = $this->criarUsuario();

        $response = $this->getJson(
            '/api/user',
            $this->autenticar($usuario)
        )->assertOk();

        $this->assertTrue(
            $response->headers->hasCacheControlDirective('no-store')
        );
    }
}