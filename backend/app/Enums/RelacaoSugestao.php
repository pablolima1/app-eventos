<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Quem enviou a sugestão. Locais e produtores são os candidatos a parceiros e ao painel dos locais.
 */
#[TypeScript]
enum RelacaoSugestao: string
{
    case Local = 'local';
    case Produtor = 'produtor';
    case Publico = 'publico';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'Trabalha no local',
            self::Produtor => 'Produtor ou artista',
            self::Publico => 'Público',
        };
    }
}
