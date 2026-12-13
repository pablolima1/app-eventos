<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API do app (PWA e, no futuro, app nativo)
|--------------------------------------------------------------------------
|
| Stateless, com tokens do Sanctum. Toda rota fica dentro de uma versão.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    //
});
