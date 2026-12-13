<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAtracao;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de atrações (query string). Tipo TS: App.Data.AtracaoFiltrosData
 */
final class AtracaoFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public ?string $busca = null,
        public ?TipoAtracao $tipo = null,
    ) {}
}
