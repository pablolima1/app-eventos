<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\CategoriaData;
use App\Http\Controllers\Controller;
use App\Services\AgendaService;
use Illuminate\Support\Collection;

final class CategoriaController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
    ) {}

    /**
     * Estilos de evento, para os filtros da agenda.
     *
     * @return Collection<int, CategoriaData>
     */
    public function index(): Collection
    {
        return CategoriaData::collect($this->agendaService->categorias(), Collection::class);
    }
}
