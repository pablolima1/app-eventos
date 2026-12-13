<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\StatusSugestao;
use Spatie\LaravelData\Data;

/**
 * Filtro da fila de sugestões (query string). Tipo TS: App.Data.SugestaoFiltrosData
 */
final class SugestaoFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public StatusSugestao $status = StatusSugestao::Pendente,
    ) {}
}
