<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Colunas pelas quais a listagem de locais pode ser ordenada.
 */
#[TypeScript]
enum LocalOrdenacao: string
{
    case Nome = 'nome';
    case CriadoEm = 'created_at';
}
