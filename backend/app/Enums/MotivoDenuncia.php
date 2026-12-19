<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum MotivoDenuncia: string
{
    case Assedio = 'assedio';
    case PerfilFalso = 'perfil_falso';
    case MenorDeIdade = 'menor_de_idade';
    case ConteudoImproprio = 'conteudo_improprio';
    case Spam = 'spam';
    case LocalFechado = 'local_fechado';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Assedio => 'Assédio',
            self::PerfilFalso => 'Perfil falso',
            self::MenorDeIdade => 'Menor de idade',
            self::ConteudoImproprio => 'Conteúdo impróprio',
            self::Spam => 'Spam',
            self::LocalFechado => 'Local estava fechado',
            self::Outro => 'Outro',
        };
    }

    /**
     * Opções para selects no front.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $item): array => ['value' => $item->value, 'label' => $item->label()],
            self::cases(),
        );
    }
}
