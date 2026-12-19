<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Especial: cadastrado no painel (show, festa, jogo no telão). Funcionamento: a noite de um bar ou
 * restaurante aberto, gerada a partir do horário semanal do local, com presença como um evento.
 */
#[TypeScript]
enum TipoEvento: string
{
    case Especial = 'especial';
    case Funcionamento = 'funcionamento';
}
