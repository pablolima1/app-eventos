<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\EventoData;
use App\Data\EventoFormData;
use App\Data\ImagemData;
use App\Data\SugestaoEventoData;
use App\Enums\EventoPeriodo;
use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Http\Requests\EventoRequest;
use App\Http\Requests\ListEventosRequest;
use App\Models\Evento;
use App\Models\User;
use App\Services\EventoService;
use App\Services\LocalService;
use App\Services\SugestaoEventoService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Cadastro de eventos no painel: valida (Form Request) → autoriza (Policy) → chama o Service → responde.
 */
final class EventoController extends Controller
{
    public function __construct(
        private readonly EventoService $eventoService,
        private readonly LocalService $localService,
        private readonly SugestaoEventoService $sugestaoService,
    ) {}

    public function index(ListEventosRequest $request): Response
    {
        Gate::authorize('viewAny', Evento::class);

        $filtros = $request->toData();

        return Inertia::render('eventos/index', [
            'eventos' => EventoData::collect($this->eventoService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'cidadeOptions' => $this->localService->opcoesDeCidades(),
            'statusOptions' => StatusEvento::options(),
            'periodoOptions' => EventoPeriodo::options(),
        ]);
    }

    /**
     * Aceita ?local_id= para já vir com o local escolhido ("Salvar e cadastrar outro") e ?sugestao= para
     * aprovar uma sugestão do "Divulgue seu evento", com o formulário já preenchido.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        Gate::authorize('create', Evento::class);

        $sugestao = $request->filled('sugestao') ? $this->sugestaoService->pendente($request->integer('sugestao')) : null;

        if ($request->filled('sugestao') && $sugestao === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Esta sugestão já foi analisada.']);

            return to_route('sugestoes.index');
        }

        return Inertia::render('eventos/create', [
            ...$this->opcoesDoFormulario(),
            'localId' => $request->integer('local_id') ?: null,
            'sugestao' => $sugestao !== null ? SugestaoEventoData::fromModel($sugestao) : null,
            'formulario' => $sugestao !== null ? $this->sugestaoService->formularioDoEvento($sugestao) : null,
        ]);
    }

    public function store(EventoRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        Gate::authorize('create', Evento::class);

        $sugestaoId = $request->sugestaoId();

        if ($sugestaoId !== null) {
            $this->sugestaoService->aprovar($sugestaoId, $request->toData(), $user, $request->capa());

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento cadastrado e sugestão aprovada.']);

            return to_route('sugestoes.index');
        }

        $evento = $this->eventoService->criar($request->toData(), $user, $request->capa());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento cadastrado.']);

        return $request->boolean('continuar')
            ? to_route('eventos.create', ['local_id' => $evento->local_id])
            : to_route('eventos.index');
    }

    public function edit(Evento $evento): Response
    {
        Gate::authorize('update', $evento);

        $evento->load(['local' => fn ($query) => $query->withTrashed(), 'cidade', 'categorias', 'atracoes']);

        return Inertia::render('eventos/edit', [
            ...$this->opcoesDoFormulario(),
            'evento' => EventoData::fromModel($evento),
            'formulario' => EventoFormData::fromModel($evento),
            'capa' => $evento->capa !== null ? ImagemData::fromImagem($evento->capa) : null,
        ]);
    }

    public function update(EventoRequest $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('update', $evento);

        $this->eventoService->atualizar($evento, $request->toData(), $request->capa(), $request->boolean('remover_capa'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento atualizado.']);

        return to_route('eventos.index');
    }

    public function duplicar(Evento $evento, #[CurrentUser] User $user): RedirectResponse
    {
        Gate::authorize('create', Evento::class);

        $evento->load(['categorias', 'atracoes']);
        $copia = $this->eventoService->duplicar($evento, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Evento duplicado para a semana seguinte, como rascunho. Revise e publique.',
        ]);

        return to_route('eventos.edit', $copia);
    }

    public function destroy(Evento $evento): RedirectResponse
    {
        Gate::authorize('delete', $evento);

        $this->eventoService->excluir($evento);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento excluído.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoesDoFormulario(): array
    {
        return [
            'localOptions' => $this->eventoService->opcoesDeLocais(),
            'categoriaOptions' => $this->eventoService->opcoesDeCategorias(),
            'atracaoOptions' => $this->eventoService->opcoesDeAtracoes(),
            'statusOptions' => StatusEvento::options(),
            'precoTipoOptions' => PrecoTipo::options(),
            'fonteOptions' => FonteEvento::options(),
        ];
    }
}
