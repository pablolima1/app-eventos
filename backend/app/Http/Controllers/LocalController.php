<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ImagemData;
use App\Data\LocalData;
use App\Http\Requests\ListLocaisRequest;
use App\Http\Requests\LocalRequest;
use App\Models\Local;
use App\Services\LocalService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Cadastro de locais no painel: valida (Form Request) → autoriza (Policy) → chama o Service → responde.
 */
final class LocalController extends Controller
{
    public function __construct(
        private readonly LocalService $localService,
    ) {}

    public function index(ListLocaisRequest $request): Response
    {
        Gate::authorize('viewAny', Local::class);

        $filtros = $request->toData();

        return Inertia::render('locais/index', [
            'locais' => LocalData::collect($this->localService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'cidadeOptions' => $this->localService->opcoesDeCidades(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Local::class);

        return Inertia::render('locais/create', [
            'cidadeOptions' => $this->localService->opcoesDeCidades(),
        ]);
    }

    public function store(LocalRequest $request): RedirectResponse
    {
        Gate::authorize('create', Local::class);

        $this->localService->criar($request->toData(), $request->capa());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Local cadastrado.']);

        return to_route('locais.index');
    }

    public function edit(Local $local): Response
    {
        Gate::authorize('update', $local);

        $local->load(['cidade', 'horarios', 'excecoes' => fn (HasMany $query) => $query->where('data', '>=', today()->toDateString())]);

        return Inertia::render('locais/edit', [
            'local' => LocalData::fromModel($local),
            'capa' => $local->capa !== null ? ImagemData::fromImagem($local->capa) : null,
            'cidadeOptions' => $this->localService->opcoesDeCidades(),
        ]);
    }

    public function update(LocalRequest $request, Local $local): RedirectResponse
    {
        Gate::authorize('update', $local);

        $this->localService->atualizar($local, $request->toData(), $request->capa(), $request->boolean('remover_capa'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Local atualizado.']);

        return to_route('locais.index');
    }

    public function destroy(Local $local): RedirectResponse
    {
        Gate::authorize('delete', $local);

        $this->localService->excluir($local);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Local excluído.']);

        return back();
    }
}
