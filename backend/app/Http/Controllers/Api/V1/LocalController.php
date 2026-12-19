<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\LocalAbertoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AgendaRequest;
use App\Services\AgendaService;
use Illuminate\Support\Collection;

/**
 * Locais no app. Público, como a agenda.
 */
final class LocalController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
    ) {}

    /**
     * Abertos agora ou abrindo mais tarde hoje, pelo horário semanal. Usa a mesma região da agenda
     * (`cidade`, ou `latitude`/`longitude` com `raio_km`); os outros filtros da agenda não valem aqui.
     *
     * @return Collection<int, LocalAbertoData>
     */
    public function abertos(AgendaRequest $request): Collection
    {
        return LocalAbertoData::collect($this->agendaService->locaisAbertos($request->toData()), Collection::class);
    }
}
