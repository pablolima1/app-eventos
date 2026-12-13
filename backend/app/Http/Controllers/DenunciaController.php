<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\AcaoModeracaoData;
use App\Data\AlvoModeracaoData;
use App\Data\DenunciaResumoData;
use App\Enums\SituacaoDenuncia;
use App\Enums\TipoAcaoModeracao;
use App\Enums\TipoAlvoDenuncia;
use App\Http\Requests\ListDenunciasRequest;
use App\Http\Requests\ModeracaoRequest;
use App\Http\Requests\ReativacaoRequest;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use App\Services\ModeracaoService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Fila de moderação: denúncias feitas pelo app.
 */
final class DenunciaController extends Controller
{
    public function __construct(
        private readonly ModeracaoService $moderacaoService,
    ) {}

    public function index(ListDenunciasRequest $request): Response
    {
        Gate::authorize('viewAny', Denuncia::class);

        $filtros = $request->toData();

        return Inertia::render('denuncias/index', [
            'denuncias' => DenunciaResumoData::collect($this->moderacaoService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'situacaoOptions' => SituacaoDenuncia::options(),
            'tipoOptions' => TipoAlvoDenuncia::options(),
        ]);
    }

    public function show(Denuncia $denuncia): Response
    {
        Gate::authorize('view', $denuncia);

        $denuncia = $this->moderacaoService->carregar($denuncia);
        $alvo = $denuncia->denunciavel;

        return Inertia::render('denuncias/show', [
            'denuncia' => DenunciaResumoData::fromModel($denuncia),
            'alvo' => $alvo instanceof User || $alvo instanceof Evento ? AlvoModeracaoData::fromModel($alvo) : null,
            'outras' => DenunciaResumoData::collect($this->moderacaoService->outrasDenuncias($denuncia)),
            'historico' => AcaoModeracaoData::collect($this->moderacaoService->historico($denuncia)),
            'acaoOptions' => array_values(array_filter(
                TipoAcaoModeracao::options(),
                fn (array $opcao): bool => $opcao['value'] !== TipoAcaoModeracao::Reativacao->value,
            )),
        ]);
    }

    public function resolver(ModeracaoRequest $request, Denuncia $denuncia, #[CurrentUser] User $moderador): RedirectResponse
    {
        Gate::authorize('update', $denuncia);

        $this->moderacaoService->resolver($denuncia, $moderador, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Denúncia resolvida.']);

        return to_route('denuncias.index');
    }

    public function descartar(Denuncia $denuncia, #[CurrentUser] User $moderador): RedirectResponse
    {
        Gate::authorize('update', $denuncia);

        $this->moderacaoService->descartar($denuncia, $moderador);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Denúncia descartada.']);

        return to_route('denuncias.index');
    }

    public function reativar(ReativacaoRequest $request, Denuncia $denuncia, #[CurrentUser] User $moderador): RedirectResponse
    {
        Gate::authorize('update', $denuncia);

        $this->moderacaoService->reativar($denuncia, $moderador, $request->motivo());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Conta reativada.']);

        return back();
    }
}
