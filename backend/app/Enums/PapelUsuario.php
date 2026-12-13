<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Papel do usuário: define o acesso ao painel administrativo.
 */
#[TypeScript]
enum PapelUsuario: string
{
    case Usuario = 'usuario';
    case Moderador = 'moderador';
    case Admin = 'admin';

    /**
     * Papéis da equipe, com acesso ao painel administrativo.
     */
    public function acessaPainel(): bool
    {
        return $this !== self::Usuario;
    }

    public function label(): string
    {
        return match ($this) {
            self::Usuario => 'Usuário',
            self::Moderador => 'Moderador',
            self::Admin => 'Administrador',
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
