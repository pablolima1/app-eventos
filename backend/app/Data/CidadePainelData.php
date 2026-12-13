<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Uf;
use App\Models\Cidade;
use Spatie\LaravelData\Data;

/**
 * Cidade no painel (listagem e edição). Os contadores só vêm na listagem.
 */
final class CidadePainelData extends Data
{
    public function __construct(
        public int $id,
        public string $nome,
        public string $slug,
        public Uf $uf,
        public float $latitude,
        public float $longitude,
        public int $raio_km,
        public bool $ativa,
        public ?int $locais_count = null,
        public ?int $eventos_futuros_count = null,
    ) {}

    public static function fromModel(Cidade $cidade): self
    {
        $atributos = $cidade->getAttributes();

        return new self(
            id: $cidade->id,
            nome: $cidade->nome,
            slug: $cidade->slug,
            uf: $cidade->uf,
            latitude: $cidade->localizacao->latitude,
            longitude: $cidade->localizacao->longitude,
            raio_km: $cidade->raio_km,
            ativa: $cidade->ativa,
            locais_count: isset($atributos['locais_count']) && is_numeric($atributos['locais_count']) ? (int) $atributos['locais_count'] : null,
            eventos_futuros_count: isset($atributos['eventos_futuros_count']) && is_numeric($atributos['eventos_futuros_count']) ? (int) $atributos['eventos_futuros_count'] : null,
        );
    }
}
