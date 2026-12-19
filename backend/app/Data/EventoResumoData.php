<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Categoria;
use App\Models\Evento;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * Evento na agenda do app (GET /api/v1/eventos). `amigos` só vem com login.
 * Espera as relações `local.cidade` e `categorias` carregadas.
 */
final class EventoResumoData extends Data
{
    /**
     * @param  list<CategoriaData>  $categorias
     */
    public function __construct(
        public string $slug,
        public TipoEvento $tipo,
        public string $titulo,
        public string $inicia_em,
        public ?string $termina_em,
        public StatusEvento $status,
        public PrecoTipo $preco_tipo,
        public ?int $preco_min,
        public ?int $preco_max,
        public ?ImagemData $capa,
        public bool $capa_do_local,
        public bool $em_destaque,
        public LocalResumoData $local,
        public array $categorias,
        public int $total_vou,
        public int $total_talvez,
        public ?int $termometro,
        public ?int $distancia_m,
        public ?AmigosQueVaoData $amigos = null,
    ) {}

    /**
     * @param  list<User>|null  $amigos  Amigos de quem está logado que vão (null sem login)
     */
    public static function fromModel(Evento $evento, ?array $amigos = null): self
    {
        // distancia_m só existe quando a busca tem um ponto de referência.
        $distancia = $evento->getAttributes()['distancia_m'] ?? null;

        return new self(
            slug: $evento->slug,
            tipo: $evento->tipo,
            titulo: $evento->titulo,
            inicia_em: $evento->inicia_em->toIso8601String(),
            termina_em: $evento->termina_em?->toIso8601String(),
            status: $evento->status,
            preco_tipo: $evento->preco_tipo,
            preco_min: $evento->preco_min,
            preco_max: $evento->preco_max,
            capa: $evento->capa !== null ? ImagemData::fromImagem($evento->capa) : ($evento->local->capa !== null ? ImagemData::fromImagem($evento->local->capa) : null),
            capa_do_local: $evento->capa === null && $evento->local->capa !== null,
            em_destaque: $evento->destaque_ate !== null && $evento->destaque_ate->isFuture(),
            local: LocalResumoData::fromModel($evento->local),
            categorias: array_values($evento->categorias->map(fn (Categoria $c): CategoriaData => CategoriaData::fromModel($c))->all()),
            total_vou: $evento->total_vou,
            total_talvez: $evento->total_talvez,
            termometro: $evento->termometro,
            distancia_m: is_numeric($distancia) ? (int) round((float) $distancia) : null,
            amigos: $amigos !== null ? AmigosQueVaoData::fromUsers($amigos) : null,
        );
    }
}
