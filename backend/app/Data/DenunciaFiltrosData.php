<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SituacaoDenuncia;
use App\Enums\TipoAlvoDenuncia;
use Spatie\LaravelData\Data;

/**
 * Filtros da fila de moderação (query string). Tipo TS: App.Data.DenunciaFiltrosData
 */
final class DenunciaFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public SituacaoDenuncia $situacao = SituacaoDenuncia::Pendentes,
        public ?TipoAlvoDenuncia $tipo = null,
    ) {}
}
