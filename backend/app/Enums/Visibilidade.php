<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Quem vê a presença de alguém num evento. Anônima é o padrão.
 */
#[TypeScript]
enum Visibilidade: string
{
    case Anonima = 'anonima';
    case Todos = 'todos';
    case QuemSigo = 'quem_sigo';
    case Mutuos = 'mutuos';

    public function label(): string
    {
        return match ($this) {
            self::Anonima => 'Anônima',
            self::Todos => 'Todos',
            self::QuemSigo => 'Quem eu sigo',
            self::Mutuos => 'Conexões mútuas',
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
