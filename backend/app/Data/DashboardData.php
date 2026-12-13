<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Painel inicial. Variações em % contra os 7 dias anteriores (null quando não há base para comparar).
 */
final class DashboardData extends Data
{
    /**
     * @param  list<array{dia: string, total: int}>  $confirmacoes_por_dia
     * @param  list<DashboardEventoData>  $eventos_em_alta
     * @param  list<DashboardCidadeData>  $cidades
     */
    public function __construct(
        public int $eventos_proxima_semana,
        public int $confirmacoes_semana,
        public ?float $confirmacoes_variacao,
        public int $novas_contas_semana,
        public ?float $novas_contas_variacao,
        public int $denuncias_pendentes,
        public array $confirmacoes_por_dia,
        public array $eventos_em_alta,
        public array $cidades,
    ) {}
}
