<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CidadeController;
use App\Http\Controllers\Api\V1\EventoController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Middleware\EnsureContaAtiva;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API do app (PWA e, no futuro, app nativo)
|--------------------------------------------------------------------------
|
| Stateless, com tokens do Sanctum ("Authorization: Bearer <token>"). Toda rota fica dentro de uma versão.
|
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    // Públicas: a agenda e o link do evento abrem sem login.
    Route::get('cidades', [CidadeController::class, 'index'])->name('cidades.index');
    Route::get('eventos', [EventoController::class, 'index'])->name('eventos.index');
    Route::get('eventos/{slug}', [EventoController::class, 'show'])->name('eventos.show');

    // Login: sem senha, por código no celular ou Google.
    Route::prefix('auth')->name('auth.')->middleware('throttle:login-app')->group(function () {
        Route::post('telefone/codigo', [AuthController::class, 'enviarCodigo'])->name('telefone.codigo');
        Route::post('telefone/entrar', [AuthController::class, 'entrarComTelefone'])->name('telefone.entrar');
        Route::post('google', [AuthController::class, 'entrarComGoogle'])->name('google');
    });

    Route::middleware(['auth:sanctum', EnsureContaAtiva::class])->group(function () {
        Route::post('auth/sair', [AuthController::class, 'sair'])->name('auth.sair');

        Route::get('eu', [PerfilController::class, 'show'])->name('eu.show');
        Route::patch('eu', [PerfilController::class, 'update'])->name('eu.update');
    });
});
