<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoriaController;
use App\Http\Controllers\Api\V1\CidadeController;
use App\Http\Controllers\Api\V1\ContaController;
use App\Http\Controllers\Api\V1\DenunciaController;
use App\Http\Controllers\Api\V1\DocumentoLegalController;
use App\Http\Controllers\Api\V1\EventoController;
use App\Http\Controllers\Api\V1\LocalController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PessoaController;
use App\Http\Controllers\Api\V1\PresencaController;
use App\Http\Controllers\Api\V1\SugestaoEventoController;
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
    Route::get('categorias', [CategoriaController::class, 'index'])->name('categorias.index');
    Route::get('locais/abertos', [LocalController::class, 'abertos'])->name('locais.abertos');
    Route::get('eventos', [EventoController::class, 'index'])->name('eventos.index');
    Route::get('eventos/{slug}', [EventoController::class, 'show'])->name('eventos.show');
    Route::get('eventos/{slug}/capa', [EventoController::class, 'capa'])->name('eventos.capa');
    Route::post('eventos/{slug}/visualizacoes', [PresencaController::class, 'visualizar'])->name('eventos.visualizacoes');

    // Termos de uso e política de privacidade em vigor.
    Route::get('legal', [DocumentoLegalController::class, 'index'])->name('legal.index');
    Route::get('legal/{tipo}', [DocumentoLegalController::class, 'show'])->name('legal.show');
    // Link de convite: mostra quem chamou (primeiro nome e foto) antes de a pessoa entrar.
    Route::get('convites/{publicId}', [PessoaController::class, 'convite'])->name('convites.show')->middleware('throttle:30,1');

    Route::post('sugestoes-evento', [SugestaoEventoController::class, 'store'])->name('sugestoes-evento.store')->middleware('throttle:5,60');

    // Login: sem senha, por código no e-mail ou no celular, ou Google.
    Route::prefix('auth')->name('auth.')->middleware('throttle:login-app')->group(function () {
        Route::post('telefone/codigo', [AuthController::class, 'enviarCodigo'])->name('telefone.codigo');
        Route::post('telefone/entrar', [AuthController::class, 'entrarComTelefone'])->name('telefone.entrar');
        Route::post('email/codigo', [AuthController::class, 'enviarCodigoPorEmail'])->name('email.codigo');
        Route::post('email/entrar', [AuthController::class, 'entrarComEmail'])->name('email.entrar');
        Route::post('google', [AuthController::class, 'entrarComGoogle'])->name('google');
    });

    Route::middleware(['auth:sanctum', EnsureContaAtiva::class])->group(function () {
        Route::post('auth/sair', [AuthController::class, 'sair'])->name('auth.sair');

        Route::get('eu', [PerfilController::class, 'show'])->name('eu.show');
        Route::patch('eu', [PerfilController::class, 'update'])->name('eu.update');
        Route::delete('eu', [ContaController::class, 'excluir'])->name('eu.destroy');
        Route::post('eu/foto', [PerfilController::class, 'trocarFoto'])->name('eu.foto.update')->middleware('throttle:10,1');
        Route::delete('eu/foto', [PerfilController::class, 'removerFoto'])->name('eu.foto.destroy');
        Route::get('eu/agenda', [PresencaController::class, 'minhaAgenda'])->name('eu.agenda');
        Route::post('eu/termos', [ContaController::class, 'aceitarTermos'])->name('eu.termos');
        Route::get('eu/dados', [ContaController::class, 'exportar'])->name('eu.dados')->middleware('throttle:6,1');

        Route::put('eventos/{slug}/presenca', [PresencaController::class, 'update'])->name('eventos.presenca.update');
        Route::delete('eventos/{slug}/presenca', [PresencaController::class, 'destroy'])->name('eventos.presenca.destroy');
        Route::get('eventos/{slug}/quem-vai', [PresencaController::class, 'quemVai'])->name('eventos.quem-vai');

        // Pessoas: {publicId} é o public_id (ULID), nunca o id do banco.
        Route::get('eu/seguindo', [PessoaController::class, 'seguindo'])->name('eu.seguindo');
        Route::get('eu/seguidores', [PessoaController::class, 'seguidores'])->name('eu.seguidores');
        Route::get('eu/bloqueados', [PessoaController::class, 'bloqueados'])->name('eu.bloqueados');
        Route::get('pessoas/{publicId}', [PessoaController::class, 'show'])->name('pessoas.show');
        Route::put('pessoas/{publicId}/seguir', [PessoaController::class, 'seguir'])->name('pessoas.seguir');
        Route::delete('pessoas/{publicId}/seguir', [PessoaController::class, 'deixarDeSeguir'])->name('pessoas.deixar-de-seguir');
        Route::put('pessoas/{publicId}/bloqueio', [PessoaController::class, 'bloquear'])->name('pessoas.bloquear');
        Route::delete('pessoas/{publicId}/bloqueio', [PessoaController::class, 'desbloquear'])->name('pessoas.desbloquear');

        Route::post('denuncias', [DenunciaController::class, 'store'])->name('denuncias.store')->middleware('throttle:20,60');
    });
});
