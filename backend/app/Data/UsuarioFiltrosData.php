<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PapelUsuario;
use App\Enums\SortDirection;
use App\Enums\StatusUsuario;
use App\Enums\UsuarioOrdenacao;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de contas do painel (query string). Tipo TS: App.Data.UsuarioFiltrosData
 */
final class UsuarioFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public ?string $busca = null,
        public ?StatusUsuario $status = null,
        public ?PapelUsuario $papel = null,
        public UsuarioOrdenacao $ordenar = UsuarioOrdenacao::CriadoEm,
        public SortDirection $direcao = SortDirection::Desc,
    ) {}
}
