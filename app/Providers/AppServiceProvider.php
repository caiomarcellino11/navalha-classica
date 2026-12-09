<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
