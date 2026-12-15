<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registra os serviços da aplicação.
     */
    public function register(): void
    {
        //
    }

    /**
     * Inicializa os serviços da aplicação.
     */
    public function boot(): void
    {
        // Garante URLs HTTPS no ambiente de produção.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Limita requisições de autenticação Web e API.
        RateLimiter::for('navalha-login', function (Request $request): array {
            $limites = [
                Limit::perMinute(5)->by('ip:'.$request->ip()),
            ];

            $email = $request->input('email');

            if (is_string($email) && trim($email) !== '') {
                $email = strtolower(trim($email));

                $limites[] = Limit::perMinute(10)
                    ->by('conta:'.hash('sha256', $email));
            }

            return $limites;
        });
    }
}