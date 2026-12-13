<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Cidade;
use Spatie\LaravelData\Data;

/**
 * Agenda de uma cidade ativa: quantos eventos publicados ela tem por vir. Agenda vazia afasta o público
 * (seção 6 do plano: "o maior risco é começar vazio").
 */
final class DashboardCidadeData extends Data
{
    public function __construct(
        public int $id,
        public string $nome,
        public int $eventos_semana,
        public int $eventos_mes,
    ) {}

    public static function fromModel(Cidade $cidade): self
    {
        $atributos = $cidade->getAttributes();
        $semana = $atributos['eventos_semana_count'] ?? 0;
        $mes = $atributos['eventos_mes_count'] ?? 0;

        return new self(
            id: $cidade->id,
            nome: $cidade->nome,
            eventos_semana: is_numeric($semana) ? (int) $semana : 0,
            eventos_mes: is_numeric($mes) ? (int) $mes : 0,
        );
    }
}
