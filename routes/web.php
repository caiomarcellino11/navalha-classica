<?php

declare(strict_types=1);

use App\Http\Controllers\Web\AgendamentoController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Página institucional
|--------------------------------------------------------------------------
*/

Route::view('/', 'web.publico.home')
    ->name('web.home');

/*
|--------------------------------------------------------------------------
| Rotas para visitantes
|--------------------------------------------------------------------------
*/

Route::middleware('guest:web')->group(function (): void {

    Route::get('/login', [AuthController::class, 'index'])
        ->name('web.login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:navalha-login')
        ->name('web.login.store');
});

/*
|--------------------------------------------------------------------------
| Rotas autenticadas
|--------------------------------------------------------------------------
*/

Route::middleware('auth:web')->group(function (): void {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('web.logout');

    Route::get('/painel', [DashboardController::class, 'index'])
        ->middleware('role:admin,recepcionista,barbeiro')
        ->name('web.painel');

    /*
    |--------------------------------------------------------------------------
    | Operações exclusivas do administrador
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
        ->name('web.')
        ->group(function (): void {

            Route::resource('clientes', ClienteController::class)
                ->parameters(['clientes' => 'cliente'])
                ->only(['destroy']);

            Route::resource('catalogo', CatalogoController::class)
                ->parameters(['catalogo' => 'item'])
                ->except(['index', 'show']);
        });

    /*
    |--------------------------------------------------------------------------
    | Administradores e recepcionistas
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,recepcionista')
        ->name('web.')
        ->group(function (): void {

            Route::resource('clientes', ClienteController::class)
                ->parameters(['clientes' => 'cliente'])
                ->except(['destroy']);

            Route::resource(
                'agendamentos',
                AgendamentoController::class
            )
                ->parameters(['agendamentos' => 'agendamento'])
                ->only(['create', 'store', 'destroy']);

            Route::patch(
                '/agendamentos/{agendamento}/status',
                [AgendamentoController::class, 'update']
            )->name('agendamentos.status');
        });

    /*
    |--------------------------------------------------------------------------
    | Consulta do catálogo e dos agendamentos
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,recepcionista,barbeiro')
        ->name('web.')
        ->group(function (): void {

            Route::resource('catalogo', CatalogoController::class)
                ->parameters(['catalogo' => 'item'])
                ->only(['index', 'show']);

            Route::resource(
                'agendamentos',
                AgendamentoController::class
            )
                ->parameters(['agendamentos' => 'agendamento'])
                ->only(['index', 'show']);
        });
});