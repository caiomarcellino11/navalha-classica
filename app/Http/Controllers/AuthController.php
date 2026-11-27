<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Autenticar o usuário.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $user = User::where('email', $dados['email'])->first();

        if (!$user || !Hash::check($dados['password'], $user->password)) {
            return response()->json([
                'message' => 'E-mail ou senha incorretos.'
            ], 401);
        }

        $expiracao = now()->addHours(8);

        $token = $user->createToken(
            'navalha-classica-api',
            ['*'],
            $expiracao
        )->plainTextToken;

        return response()->json([
            'message' => 'Login realizado com sucesso.',
            'token_type' => 'Bearer',
            'token' => $token,
            'expires_at' => $expiracao->toISOString(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200)->header('Cache-Control', 'no-store');
    }

    /**
     * Encerrar a autenticação atual.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (!$token instanceof PersonalAccessToken) {
            return response()->json([
                'message' => 'Token de autenticação inválido.'
            ], 403);
        }

        $token->delete();

        return response()->json([
            'message' => 'Logout realizado com sucesso.'
        ], 200);
    }
}