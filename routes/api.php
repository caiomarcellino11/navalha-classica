<?php

use App\Http\Controllers\AgendamentoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ClienteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas públicas
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:navalha-login')
    ->name('login');

/*
|--------------------------------------------------------------------------
| Rotas autenticadas
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/user', [AuthController::class, 'me']);

    /*
    |--------------------------------------------------------------------------
    | Consulta do catálogo e dos agendamentos
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,recepcionista,barbeiro')
        ->group(function () {

            Route::apiResource('catalogo', CatalogoController::class)
                ->parameters(['catalogo' => 'item'])
                ->only(['index', 'show']);

            Route::apiResource('agendamentos', AgendamentoController::class)
                ->parameters(['agendamentos' => 'agendamento'])
                ->only(['index', 'show']);

        });

    /*
    |--------------------------------------------------------------------------
    | Administradores e recepcionistas
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,recepcionista')->group(function () {

        Route::apiResource('clientes', ClienteController::class)
            ->parameters(['clientes' => 'cliente'])
            ->except(['destroy']);

        Route::apiResource('agendamentos', AgendamentoController::class)
            ->parameters(['agendamentos' => 'agendamento'])
            ->only(['store', 'destroy']);

        Route::patch('/agendamentos/{agendamento}/status', [
            AgendamentoController::class,
            'update',
        ])->name('agendamentos.status');

    });

    /*
    |--------------------------------------------------------------------------
    | Exclusivo para administradores
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')->group(function () {

        Route::delete('/clientes/{cliente}', [
            ClienteController::class,
            'destroy',
        ])->name('clientes.destroy');

        Route::apiResource('catalogo', CatalogoController::class)
            ->parameters(['catalogo' => 'item'])
            ->only(['store', 'update', 'destroy']);

    });

});