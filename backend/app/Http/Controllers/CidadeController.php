<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\CidadePainelData;
use App\Enums\Uf;
use App\Http\Requests\CidadeRequest;
use App\Models\Cidade;
use App\Models\User;
use App\Services\CidadeService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class CidadeController extends Controller
{
    public function __construct(
        private readonly CidadeService $cidadeService,
    ) {}

    public function index(#[CurrentUser] User $user): Response
    {
        Gate::authorize('viewAny', Cidade::class);

        return Inertia::render('cidades/index', [
            'cidades' => CidadePainelData::collect($this->cidadeService->listar()),
            'podeEditar' => $user->can('create', Cidade::class),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Cidade::class);

        return Inertia::render('cidades/create', [
            'ufOptions' => Uf::options(),
        ]);
    }

    public function store(CidadeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Cidade::class);

        $this->cidadeService->criar($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cidade cadastrada.']);

        return to_route('cidades.index');
    }

    public function edit(Cidade $cidade): Response
    {
        Gate::authorize('update', $cidade);

        return Inertia::render('cidades/edit', [
            'cidade' => CidadePainelData::fromModel($cidade),
            'ufOptions' => Uf::options(),
        ]);
    }

    public function update(CidadeRequest $request, Cidade $cidade): RedirectResponse
    {
        Gate::authorize('update', $cidade);

        $this->cidadeService->atualizar($cidade, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cidade atualizada.']);

        return to_route('cidades.index');
    }

    public function destroy(Cidade $cidade): RedirectResponse
    {
        Gate::authorize('delete', $cidade);

        $this->cidadeService->excluir($cidade);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cidade excluída.']);

        return back();
    }
}
