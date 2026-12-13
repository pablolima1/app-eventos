<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\EventoDetalheData;
use App\Data\EventoResumoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AgendaRequest;
use App\Services\AgendaService;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Agenda pública: não exige login (o link do evento abre para qualquer pessoa).
 */
final class EventoController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
    ) {}

    /**
     * @return PaginatedDataCollection<int, EventoResumoData>
     */
    public function index(AgendaRequest $request): PaginatedDataCollection
    {
        return EventoResumoData::collect($this->agendaService->listar($request->toData()), PaginatedDataCollection::class);
    }

    public function show(string $slug): EventoDetalheData
    {
        $evento = $this->agendaService->evento($slug);

        return EventoDetalheData::fromModel($evento, $this->agendaService->perfilPublico($evento));
    }
}
