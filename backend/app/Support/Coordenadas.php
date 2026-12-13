<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Ponto geográfico (WGS 84, SRID 4326) em graus decimais.
 */
final readonly class Coordenadas
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
        if ($latitude < -90 || $latitude > 90) {
            throw new InvalidArgumentException("Latitude fora do intervalo: {$latitude}");
        }

        if ($longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException("Longitude fora do intervalo: {$longitude}");
        }
    }
}
