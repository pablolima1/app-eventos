<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Resposta do login no app: o token Sanctum (enviar como "Authorization: Bearer ...") e o perfil.
 */
final class SessaoData extends Data
{
    public function __construct(
        public string $token,
        public bool $novo_usuario,
        public PerfilData $usuario,
    ) {}
}
