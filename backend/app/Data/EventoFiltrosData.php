<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\EventoPeriodo;
use App\Enums\StatusEvento;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de eventos (query string). Tipo TS: App.Data.EventoFiltrosData
 */
final class EventoFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public ?string $busca = null,
        public ?int $cidade_id = null,
        public ?StatusEvento $status = null,
        public EventoPeriodo $periodo = EventoPeriodo::Proximos,
    ) {}
}
