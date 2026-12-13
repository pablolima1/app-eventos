<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Evento;
use Spatie\LaravelData\Data;

/**
 * Evento na lista "em alta" do painel. Espera `local` e `cidade` carregados.
 */
final class DashboardEventoData extends Data
{
    public function __construct(
        public int $id,
        public string $titulo,
        public string $local,
        public string $cidade,
        public string $inicia_em,
        public int $total_vou,
        public int $total_talvez,
        public ?int $termometro,
    ) {}

    public static function fromModel(Evento $evento): self
    {
        return new self(
            id: $evento->id,
            titulo: $evento->titulo,
            local: $evento->local->nome,
            cidade: $evento->cidade->nome,
            inicia_em: $evento->inicia_em->toIso8601String(),
            total_vou: $evento->total_vou,
            total_talvez: $evento->total_talvez,
            termometro: $evento->termometro,
        );
    }
}
