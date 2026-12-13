<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Recorte de datas da listagem de eventos no painel.
 */
#[TypeScript]
enum EventoPeriodo: string
{
    case Proximos = 'proximos';
    case Passados = 'passados';
    case Todos = 'todos';

    public function label(): string
    {
        return match ($this) {
            self::Proximos => 'Próximos',
            self::Passados => 'Passados',
            self::Todos => 'Todos',
        };
    }

    /**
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
