<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Uf;
use App\Support\Coordenadas;
use Spatie\LaravelData\Data;

/**
 * Criar/editar cidade no painel. Tipa o formulário: App.Data.CidadeFormData
 */
final class CidadeFormData extends Data
{
    public function __construct(
        public string $nome,
        public Uf $uf,
        public float $latitude,
        public float $longitude,
        public int $raio_km,
        public bool $ativa,
    ) {}

    /**
     * Atributos para o Model (o slug é definido pelo CidadeService).
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'uf' => $this->uf,
            'localizacao' => new Coordenadas($this->latitude, $this->longitude),
            'raio_km' => $this->raio_km,
            'ativa' => $this->ativa,
        ];
    }
}
