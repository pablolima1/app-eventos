<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum StatusDenuncia: string
{
    case Aberta = 'aberta';
    case EmAnalise = 'em_analise';
    case Resolvida = 'resolvida';
    case Descartada = 'descartada';

    /**
     * Ainda espera decisão da moderação.
     */
    public function pendente(): bool
    {
        return $this === self::Aberta || $this === self::EmAnalise;
    }

    public function label(): string
    {
        return match ($this) {
            self::Aberta => 'Aberta',
            self::EmAnalise => 'Em análise',
            self::Resolvida => 'Resolvida',
            self::Descartada => 'Descartada',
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
