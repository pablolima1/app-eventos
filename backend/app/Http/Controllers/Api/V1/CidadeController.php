<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\CidadeData;
use App\Http\Controllers\Controller;
use App\Services\AgendaService;
use Illuminate\Support\Collection;

final class CidadeController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
    ) {}

    /**
     * Cidades atendidas pelo app.
     *
     * @return Collection<int, CidadeData>
     */
    public function index(): Collection
    {
        return CidadeData::collect($this->agendaService->cidades(), Collection::class);
    }
}
