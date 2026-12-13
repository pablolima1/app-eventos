<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\EventoResumoData;
use App\Data\MinhaPresencaData;
use App\Data\PessoaPresenteData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PresencaRequest;
use App\Http\Requests\Api\VisualizacaoRequest;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\PresencaService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Spatie\LaravelData\PaginatedDataCollection;

final class PresencaController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
        private readonly PresencaService $presencaService,
    ) {}

    /**
     * Confirma ou altera a presença ("vou" / "talvez") e a visibilidade dela.
     */
    public function update(PresencaRequest $request, #[CurrentUser] User $user, string $slug): JsonResponse
    {
        $evento = $this->agendaService->evento($slug);
        $presenca = $this->presencaService->confirmar($user, $evento, $request->toData());

        return response()->json([
            'presenca' => MinhaPresencaData::fromModel($presenca),
            'total_vou' => $evento->total_vou,
            'total_talvez' => $evento->total_talvez,
        ]);
    }

    public function destroy(#[CurrentUser] User $user, string $slug): Response
    {
        $this->presencaService->cancelar($user, $this->agendaService->evento($slug));

        return response()->noContent();
    }

    /**
     * Pessoas que confirmaram e que o usuário pode ver. As anônimas entram só nos totais.
     *
     * @return PaginatedDataCollection<int, PessoaPresenteData>
     */
    public function quemVai(#[CurrentUser] User $user, string $slug): PaginatedDataCollection
    {
        $evento = $this->agendaService->evento($slug);

        return PessoaPresenteData::collect($this->presencaService->quemVai($evento, $user), PaginatedDataCollection::class);
    }

    /**
     * "Minha agenda": eventos em que o usuário confirmou presença e que ainda não terminaram.
     *
     * @return PaginatedDataCollection<int, EventoResumoData>
     */
    public function minhaAgenda(#[CurrentUser] User $user): PaginatedDataCollection
    {
        return EventoResumoData::collect($this->presencaService->minhaAgenda($user), PaginatedDataCollection::class);
    }

    public function visualizar(VisualizacaoRequest $request, string $slug): Response
    {
        $user = $request->user('sanctum');

        $this->presencaService->registrarVisualizacao(
            $this->agendaService->evento($slug),
            $user instanceof User ? $user : null,
            $request->dispositivo(),
        );

        return response()->noContent();
    }
}
