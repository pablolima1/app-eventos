<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * O que o app deixa denunciar. Cada valor é também o nome curto do morph map (denuncias.denunciavel_type).
 */
#[TypeScript]
enum TipoAlvoDenuncia: string
{
    case Usuario = 'user';
    case Evento = 'evento';

    public function label(): string
    {
        return match ($this) {
            self::Usuario => 'Pessoa',
            self::Evento => 'Evento',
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
