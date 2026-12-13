<?php

use App\Http\Controllers\Api\V1\CidadeController;
use App\Http\Controllers\Api\V1\EventoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API do app (PWA e, no futuro, app nativo)
|--------------------------------------------------------------------------
|
| Stateless, com tokens do Sanctum. Toda rota fica dentro de uma versão.
|
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    // Públicas: a agenda e o link do evento abrem sem login.
    Route::get('cidades', [CidadeController::class, 'index'])->name('cidades.index');
    Route::get('eventos', [EventoController::class, 'index'])->name('eventos.index');
    Route::get('eventos/{slug}', [EventoController::class, 'show'])->name('eventos.show');
});
