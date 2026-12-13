<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Models\Evento;
use Spatie\LaravelData\Data;

/**
 * Evento enviado ao painel (listagem e cabeçalho da edição). Tipo TS: App.Data.EventoData
 *
 * Espera o evento com as relações `local` e `cidade` carregadas.
 */
final class EventoData extends Data
{
    public function __construct(
        public int $id,
        public string $titulo,
        public string $slug,
        public int $local_id,
        public string $local_nome,
        public string $cidade_nome,
        public string $inicia_em,
        public ?string $termina_em,
        public PrecoTipo $preco_tipo,
        public ?int $preco_min,
        public ?int $preco_max,
        public StatusEvento $status,
        public bool $em_destaque,
        public int $total_vou,
        public int $total_talvez,
        public ?int $termometro,
    ) {}

    public static function fromModel(Evento $evento): self
    {
        return new self(
            id: $evento->id,
            titulo: $evento->titulo,
            slug: $evento->slug,
            local_id: $evento->local_id,
            local_nome: $evento->local->nome,
            cidade_nome: $evento->cidade->nome,
            inicia_em: $evento->inicia_em->toIso8601String(),
            termina_em: $evento->termina_em?->toIso8601String(),
            preco_tipo: $evento->preco_tipo,
            preco_min: $evento->preco_min,
            preco_max: $evento->preco_max,
            status: $evento->status,
            em_destaque: $evento->destaque_ate !== null && $evento->destaque_ate->isFuture(),
            total_vou: $evento->total_vou,
            total_talvez: $evento->total_talvez,
            termometro: $evento->termometro,
        );
    }
}
