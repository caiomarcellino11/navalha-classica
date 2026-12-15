<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Verifica se o usuário possui um dos perfis permitidos.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (!$user) {
            return $this->naoAutenticado($request);
        }

        if (!in_array($user->role, $roles, true)) {
            return $this->acessoNegado($request);
        }

        return $next($request);
    }

    /**
     * Trata requisições de usuários não autenticados.
     */
    private function naoAutenticado(Request $request): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Usuário não autenticado.',
            ], 401);
        }

        return redirect()->guest(route('web.login'));
    }

    /**
     * Trata acessos sem a permissão necessária.
     */
    private function acessoNegado(Request $request): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Você não possui permissão para realizar esta operação.',
            ], 403);
        }

        abort(403, 'Você não possui permissão para realizar esta operação.');
    }
}