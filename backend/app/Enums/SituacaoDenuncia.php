<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Filtro da fila de moderação. "Pendentes" junta as abertas e as em análise.
 */
#[TypeScript]
enum SituacaoDenuncia: string
{
    case Pendentes = 'pendentes';
    case Resolvidas = 'resolvidas';
    case Descartadas = 'descartadas';
    case Todas = 'todas';

    public function label(): string
    {
        return match ($this) {
            self::Pendentes => 'Pendentes',
            self::Resolvidas => 'Resolvidas',
            self::Descartadas => 'Descartadas',
            self::Todas => 'Todas',
        };
    }

    /**
     * @return list<StatusDenuncia>
     */
    public function status(): array
    {
        return match ($this) {
            self::Pendentes => [StatusDenuncia::Aberta, StatusDenuncia::EmAnalise],
            self::Resolvidas => [StatusDenuncia::Resolvida],
            self::Descartadas => [StatusDenuncia::Descartada],
            self::Todas => StatusDenuncia::cases(),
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
