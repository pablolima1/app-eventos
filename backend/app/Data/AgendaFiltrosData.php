<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PeriodoAgenda;
use Spatie\LaravelData\Data;

/**
 * Filtros da agenda no app (query string de GET /api/v1/eventos).
 *
 * Região: `latitude`/`longitude` (perto de mim, com `raio_km`) ou `cidade` (slug; usa o raio da cidade).
 * `com_atracao`: só os eventos especiais, sem os horários de funcionamento dos locais.
 */
final class AgendaFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public PeriodoAgenda $periodo = PeriodoAgenda::Proximos,
        public ?string $cidade = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?int $raio_km = null,
        public ?string $categoria = null,
        public bool $gratuito = false,
        public bool $com_atracao = false,
    ) {}
}
