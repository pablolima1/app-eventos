<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum PrecoTipo: string
{
    case Gratuito = 'gratuito';
    case Pago = 'pago';
    case NaoInformado = 'nao_informado';

    public function label(): string
    {
        return match ($this) {
            self::Gratuito => 'Gratuito',
            self::Pago => 'Pago',
            self::NaoInformado => 'Não informado',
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
