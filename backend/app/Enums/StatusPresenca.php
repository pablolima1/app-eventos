<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum StatusPresenca: string
{
    case Vou = 'vou';
    case Talvez = 'talvez';

    public function label(): string
    {
        return match ($this) {
            self::Vou => 'Vou',
            self::Talvez => 'Talvez',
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
