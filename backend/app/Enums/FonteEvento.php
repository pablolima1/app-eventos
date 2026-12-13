<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * De onde veio a informação do evento.
 */
#[TypeScript]
enum FonteEvento: string
{
    case Manual = 'manual';
    case Instagram = 'instagram';
    case Parceiro = 'parceiro';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Cadastro manual',
            self::Instagram => 'Instagram',
            self::Parceiro => 'Parceiro',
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
