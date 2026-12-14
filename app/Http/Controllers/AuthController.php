<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Hash fictício utilizado quando o usuário não existe.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$xdmNBqouOV1VwpGff22QrOG007EFuKxtRUwm8TL9azb0XYHtFpXXG';

    /**
     * Autentica o usuário.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $user = User::where('email', $dados['email'])->first();

        // Verifica um hash mesmo quando o usuário não existe.
        $hash = $user?->password ?? self::DUMMY_PASSWORD_HASH;

        $senhaValida = Hash::check($dados['password'], $hash);

        // Mantém a mesma resposta para credenciais inválidas.
        if (!$user || !$senhaValida) {
            return response()->json([
                'message' => 'E-mail ou senha incorretos.',
            ], 401);
        }

        $expiracao = now()->addHours(8);

        $token = $user->createToken(
            'navalha-classica-api',
            ['*'],
            $expiracao
        )->plainTextToken;

        $usuario = (new UserResource($user))->resolve($request);

        return response()->json([
            'message' => 'Login realizado com sucesso.',
            'token_type' => 'Bearer',
            'token' => $token,
            'expires_at' => $expiracao->toISOString(),
            'user' => Arr::only($usuario, [
                'id',
                'name',
                'email',
            ]),
        ], 200)->header('Cache-Control', 'no-store');
    }

    /**
     * Retorna os dados do usuário autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        $usuario = new UserResource($request->user());

        return response()->json(
            $usuario->resolve($request),
            200
        )->header('Cache-Control', 'no-store');
    }

    /**
     * Encerra a autenticação atual.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (!$token instanceof PersonalAccessToken) {
            return response()->json([
                'message' => 'Token de autenticação inválido.',
            ], 403);
        }

        $token->delete();

        return response()->json([
            'message' => 'Logout realizado com sucesso.',
        ], 200);
    }
}