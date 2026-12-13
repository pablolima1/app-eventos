<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Gênero informado no perfil.
 */
#[TypeScript]
enum Genero: string
{
    case Mulher = 'mulher';
    case Homem = 'homem';
    case NaoBinario = 'nao_binario';
    case PrefiroNaoDizer = 'prefiro_nao_dizer';

    public function label(): string
    {
        return match ($this) {
            self::Mulher => 'Mulher',
            self::Homem => 'Homem',
            self::NaoBinario => 'Não binário',
            self::PrefiroNaoDizer => 'Prefiro não dizer',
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
