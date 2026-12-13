<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Soma das presenças e visualizações de um conjunto de eventos já iniciados (de um local ou de uma cidade).
 */
final readonly class HistoricoPresencas
{
    public function __construct(
        public int $eventos = 0,
        public float $presencas = 0,
        public int $visualizacoes = 0,
    ) {}
}
