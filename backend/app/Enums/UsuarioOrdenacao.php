<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Colunas pelas quais a listagem de contas do painel pode ser ordenada.
 */
#[TypeScript]
enum UsuarioOrdenacao: string
{
    case Nome = 'name';
    case CriadoEm = 'created_at';
}
