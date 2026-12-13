<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Uf;
use App\Models\Cidade;
use Spatie\LaravelData\Data;

final class CidadeData extends Data
{
    public function __construct(
        public string $slug,
        public string $nome,
        public Uf $uf,
        public float $latitude,
        public float $longitude,
        public int $raio_km,
    ) {}

    public static function fromModel(Cidade $cidade): self
    {
        return new self(
            slug: $cidade->slug,
            nome: $cidade->nome,
            uf: $cidade->uf,
            latitude: $cidade->localizacao->latitude,
            longitude: $cidade->localizacao->longitude,
            raio_km: $cidade->raio_km,
        );
    }
}
