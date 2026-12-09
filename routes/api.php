<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use Illuminate\Http\Request;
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

    Route::get('/user', function (Request $request) {
        return $request->user();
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

    });

    /*
    |--------------------------------------------------------------------------
    | Exclusivo para administradores
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')->group(function () {

        Route::delete('/clientes/{cliente}', [
            ClienteController::class,
            'destroy'
        ])->name('clientes.destroy');

    });

});