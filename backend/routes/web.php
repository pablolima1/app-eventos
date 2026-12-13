<?php

use App\Http\Controllers\AtracaoController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\PwaManifestController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::middleware(['auth', 'verified', 'can:acessar-painel'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('eventos', EventoController::class)->except('show');
    Route::post('eventos/{evento}/duplicar', [EventoController::class, 'duplicar'])->name('eventos.duplicar');

    Route::resource('locais', LocalController::class)
        ->parameters(['locais' => 'local'])
        ->except('show');

    Route::resource('atracoes', AtracaoController::class)
        ->parameters(['atracoes' => 'atracao'])
        ->except('show');
});

require __DIR__.'/settings.php';
