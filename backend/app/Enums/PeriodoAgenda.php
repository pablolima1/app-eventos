<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Filtros de data da agenda no app.
 */
#[TypeScript]
enum PeriodoAgenda: string
{
    case Hoje = 'hoje';
    case FimDeSemana = 'fim_de_semana';
    case Proximos = 'proximos';
}
