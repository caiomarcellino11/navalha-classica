<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventWebCache
{
    /**
     * Impede o armazenamento de respostas Web em cache.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $response = $next($request);

        $response->headers->set(
            'Cache-Control',
            'private, no-store, max-age=0'
        );

        return $response;
    }
}