<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\LocalExcecao;
use Spatie\LaravelData\Data;

/**
 * Exceção ao horário da semana num dia (formulário do painel): fechado, ou um horário especial
 * no lugar do da semana. Data "AAAA-MM-DD" e horas "HH:MM"; `fecha` menor ou igual a `abre` = fecha
 * no dia seguinte. Tipo TS: App.Data.LocalExcecaoData
 */
final class LocalExcecaoData extends Data
{
    public function __construct(
        public string $data,
        public bool $fechado,
        public ?string $abre,
        public ?string $fecha,
        public ?string $motivo,
    ) {}

    public static function fromModel(LocalExcecao $excecao): self
    {
        return new self(
            data: $excecao->data->toDateString(),
            fechado: $excecao->fechado(),
            abre: $excecao->abre !== null ? substr($excecao->abre, 0, 5) : null,
            fecha: $excecao->fecha !== null ? substr($excecao->fecha, 0, 5) : null,
            motivo: $excecao->motivo,
        );
    }
}
