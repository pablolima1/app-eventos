<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TipoAcaoModeracao: string
{
    case Advertencia = 'advertencia';
    case Suspensao = 'suspensao';
    case Banimento = 'banimento';
    case RemocaoConteudo = 'remocao_conteudo';
    case Reativacao = 'reativacao';

    public function label(): string
    {
        return match ($this) {
            self::Advertencia => 'Advertência',
            self::Suspensao => 'Suspensão',
            self::Banimento => 'Banimento',
            self::RemocaoConteudo => 'Remoção de conteúdo',
            self::Reativacao => 'Reativação',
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
