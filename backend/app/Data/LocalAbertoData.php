<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalHorario;
use App\Support\Funcionamento;
use Spatie\LaravelData\Data;

/**
 * Local em "Abertos agora" no app: aberto (até `fecha_em`) ou abrindo mais tarde hoje (`abre_em`).
 * Espera `cidade` e `horarios` carregados.
 */
final class LocalAbertoData extends Data
{
    /**
     * @param  list<LocalHorarioData>  $horarios  Horário da semana inteira, para a ficha do local
     */
    public function __construct(
        public LocalResumoData $local,
        public bool $aberto_agora,
        public string $abre_em,
        public string $fecha_em,
        public array $horarios,
        public ?EventoHojeData $evento_hoje,
        public ?int $distancia_m,
    ) {}

    public static function fromLocal(Local $local, Funcionamento $funcionamento, ?Evento $eventoHoje): self
    {
        // distancia_m só existe quando a busca tem um ponto de referência.
        $distancia = $local->getAttributes()['distancia_m'] ?? null;

        return new self(
            local: LocalResumoData::fromModel($local),
            aberto_agora: $funcionamento->aberto,
            abre_em: $funcionamento->abre->toIso8601String(),
            fecha_em: $funcionamento->fecha->toIso8601String(),
            horarios: array_values($local->horarios->map(fn (LocalHorario $horario): LocalHorarioData => LocalHorarioData::fromModel($horario))->all()),
            evento_hoje: $eventoHoje !== null ? EventoHojeData::fromModel($eventoHoje) : null,
            distancia_m: is_numeric($distancia) ? (int) round((float) $distancia) : null,
        );
    }
}
