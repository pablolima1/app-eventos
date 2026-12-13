<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\AtracaoData;
use App\Enums\TipoAtracao;
use App\Http\Requests\AtracaoRequest;
use App\Http\Requests\ListAtracoesRequest;
use App\Models\Atracao;
use App\Services\AtracaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

final class AtracaoController extends Controller
{
    public function __construct(
        private readonly AtracaoService $atracaoService,
    ) {}

    public function index(ListAtracoesRequest $request): Response
    {
        Gate::authorize('viewAny', Atracao::class);

        $filtros = $request->toData();

        return Inertia::render('atracoes/index', [
            'atracoes' => AtracaoData::collect($this->atracaoService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'tipoOptions' => TipoAtracao::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Atracao::class);

        return Inertia::render('atracoes/create', [
            'tipoOptions' => TipoAtracao::options(),
        ]);
    }

    public function store(AtracaoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Atracao::class);

        $this->atracaoService->criar($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atração cadastrada.']);

        return to_route('atracoes.index');
    }

    public function edit(Atracao $atracao): Response
    {
        Gate::authorize('update', $atracao);

        return Inertia::render('atracoes/edit', [
            'atracao' => AtracaoData::fromModel($atracao),
            'tipoOptions' => TipoAtracao::options(),
        ]);
    }

    public function update(AtracaoRequest $request, Atracao $atracao): RedirectResponse
    {
        Gate::authorize('update', $atracao);

        $this->atracaoService->atualizar($atracao, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atração atualizada.']);

        return to_route('atracoes.index');
    }

    public function destroy(Atracao $atracao): RedirectResponse
    {
        Gate::authorize('delete', $atracao);

        $this->atracaoService->excluir($atracao);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atração excluída.']);

        return back();
    }
}
