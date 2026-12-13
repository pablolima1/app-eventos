<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Local;
use Spatie\LaravelData\Data;

/**
 * Local na agenda do app. Espera a relação `cidade` carregada.
 */
final class LocalResumoData extends Data
{
    public function __construct(
        public string $slug,
        public string $nome,
        public ?string $bairro,
        public ?string $logradouro,
        public ?string $numero,
        public string $cidade,
        public string $cidade_slug,
        public float $latitude,
        public float $longitude,
        public ?string $instagram,
        public bool $verificado,
        public ?ImagemData $capa,
    ) {}

    public static function fromModel(Local $local): self
    {
        return new self(
            slug: $local->slug,
            nome: $local->nome,
            bairro: $local->bairro,
            logradouro: $local->logradouro,
            numero: $local->numero,
            cidade: $local->cidade->nome,
            cidade_slug: $local->cidade->slug,
            latitude: $local->localizacao->latitude,
            longitude: $local->localizacao->longitude,
            instagram: $local->instagram,
            verificado: $local->verificado,
            capa: $local->capa !== null ? ImagemData::fromImagem($local->capa) : null,
        );
    }
}
