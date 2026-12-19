<?php

use App\Http\Controllers\AtracaoController;
use App\Http\Controllers\CidadeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DenunciaController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\SugestaoEventoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::middleware(['auth', 'verified', 'can:acessar-painel'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('eventos', EventoController::class)->except('show');
    Route::post('eventos/{evento}/duplicar', [EventoController::class, 'duplicar'])->name('eventos.duplicar');

    Route::resource('locais', LocalController::class)
        ->parameters(['locais' => 'local'])
        ->except('show');

    Route::resource('atracoes', AtracaoController::class)
        ->parameters(['atracoes' => 'atracao'])
        ->except('show');

    Route::resource('cidades', CidadeController::class)->except('show');

    Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');

    Route::get('denuncias', [DenunciaController::class, 'index'])->name('denuncias.index');
    Route::get('denuncias/{denuncia}', [DenunciaController::class, 'show'])->name('denuncias.show');
    Route::post('denuncias/{denuncia}/resolver', [DenunciaController::class, 'resolver'])->name('denuncias.resolver');
    Route::post('denuncias/{denuncia}/descartar', [DenunciaController::class, 'descartar'])->name('denuncias.descartar');
    Route::post('denuncias/{denuncia}/reativar', [DenunciaController::class, 'reativar'])->name('denuncias.reativar');

    Route::get('sugestoes', [SugestaoEventoController::class, 'index'])->name('sugestoes.index');
    Route::get('sugestoes/{sugestao}', [SugestaoEventoController::class, 'show'])->name('sugestoes.show');
    Route::post('sugestoes/{sugestao}/recusar', [SugestaoEventoController::class, 'recusar'])->name('sugestoes.recusar');
});

require __DIR__.'/settings.php';
