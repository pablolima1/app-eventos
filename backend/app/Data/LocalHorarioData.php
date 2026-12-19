<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\LocalHorario;
use Spatie\LaravelData\Data;

/**
 * Um intervalo do horário semanal (formulário do painel e app). Horas em "HH:MM"; `fecha` menor
 * ou igual a `abre` = fecha no dia seguinte. Tipo TS: App.Data.LocalHorarioData
 */
final class LocalHorarioData extends Data
{
    public function __construct(
        /** 0 = domingo ... 6 = sábado */
        public int $dia_semana,
        public string $abre,
        public string $fecha,
    ) {}

    public static function fromModel(LocalHorario $horario): self
    {
        return new self(
            dia_semana: $horario->dia_semana,
            abre: substr($horario->abre, 0, 5),
            fecha: substr($horario->fecha, 0, 5),
        );
    }
}
