<?php

declare(strict_types=1);

use App\Http\Middleware\PreventWebCache;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Registra o middleware de autorização por perfil.
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Impede o armazenamento das respostas Web em cache.
        $middleware->prependToGroup(
            'web',
            PreventWebCache::class
        );

        // Redireciona visitantes para o login.
        $middleware->redirectGuestsTo('/login');

        // Redireciona usuários autenticados ao painel.
        $middleware->redirectUsersTo('/painel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Mantém respostas JSON nas requisições da API.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool =>
                $request->is('api/*')
                || $request->expectsJson(),
        );

        // Padroniza os erros 404 da API.
        $exceptions->render(function (
            NotFoundHttpException $exception,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Recurso não encontrado.',
                ], 404);
            }
        });
    })
    ->create();