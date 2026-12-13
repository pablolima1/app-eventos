<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\SugestaoEventoData;
use App\Enums\StatusSugestao;
use App\Http\Requests\ListSugestoesRequest;
use App\Http\Requests\RecusaSugestaoRequest;
use App\Models\SugestaoEvento;
use App\Models\User;
use App\Services\SugestaoEventoService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Fila de eventos enviados pelo "Divulgue seu evento". A aprovação acontece no cadastro de eventos
 * (EventoController::create com ?sugestao=), para a equipe revisar tudo antes de publicar.
 */
final class SugestaoEventoController extends Controller
{
    public function __construct(
        private readonly SugestaoEventoService $sugestaoService,
    ) {}

    public function index(ListSugestoesRequest $request): Response
    {
        Gate::authorize('viewAny', SugestaoEvento::class);

        $filtros = $request->toData();

        return Inertia::render('sugestoes/index', [
            'sugestoes' => SugestaoEventoData::collect($this->sugestaoService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'statusOptions' => StatusSugestao::options(),
        ]);
    }

    public function show(SugestaoEvento $sugestao): Response
    {
        Gate::authorize('view', $sugestao);

        return Inertia::render('sugestoes/show', [
            'sugestao' => SugestaoEventoData::fromModel($this->sugestaoService->carregar($sugestao)),
        ]);
    }

    public function recusar(RecusaSugestaoRequest $request, SugestaoEvento $sugestao, #[CurrentUser] User $user): RedirectResponse
    {
        Gate::authorize('update', $sugestao);

        $this->sugestaoService->recusar($sugestao, $request->motivo(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sugestão recusada.']);

        return to_route('sugestoes.index');
    }
}
