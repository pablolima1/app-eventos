<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\LocalOrdenacao;
use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de locais (query string). Tipo TS: App.Data.LocalFiltrosData
 */
final class LocalFiltrosData extends Data
{
    public const int POR_PAGINA = 15;

    public function __construct(
        public ?string $busca = null,
        public ?int $cidade_id = null,
        public LocalOrdenacao $ordenar = LocalOrdenacao::Nome,
        public SortDirection $direcao = SortDirection::Asc,
    ) {}
}
