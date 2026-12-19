<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Evento;
use Spatie\LaravelData\Data;

/**
 * Evento de hoje num local aberto: só o necessário para o selo e o link.
 */
final class EventoHojeData extends Data
{
    public function __construct(
        public string $slug,
        public string $titulo,
        public string $inicia_em,
    ) {}

    public static function fromModel(Evento $evento): self
    {
        return new self(
            slug: $evento->slug,
            titulo: $evento->titulo,
            inicia_em: $evento->inicia_em->toIso8601String(),
        );
    }
}
