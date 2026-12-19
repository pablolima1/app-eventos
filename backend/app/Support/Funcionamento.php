<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\LocalHorario;
use Carbon\CarbonImmutable;

/**
 * Situação de um local agora, a partir do horário semanal: aberto (e até quando) ou abrindo mais
 * tarde na mesma noite. A "noite" vai até a hora da virada (ex.: 5h), como na agenda.
 */
final readonly class Funcionamento
{
    public function __construct(
        public bool $aberto,
        public CarbonImmutable $abre,
        public CarbonImmutable $fecha,
    ) {}

    /**
     * Null quando o local não abre mais nesta noite.
     *
     * @param  iterable<LocalHorario>  $horarios
     * @param  int  $horaVirada  Hora em que a noite termina (ex.: 5 = abrir às 2h ainda é hoje)
     */
    public static function agora(iterable $horarios, CarbonImmutable $agora, int $horaVirada): ?self
    {
        $diaDaNoite = $agora->subHours($horaVirada)->startOfDay();
        $fimDaNoite = $diaDaNoite->addDay()->addHours($horaVirada);
        $intervalos = self::intervalos($horarios, $diaDaNoite->subDay(), $diaDaNoite->addDay());

        foreach ($intervalos as [$abre, $fecha]) {
            if ($abre <= $agora && $agora < $fecha) {
                return new self(true, $abre, $fecha);
            }

            if ($abre > $agora && $abre < $fimDaNoite) {
                return new self(false, $abre, $fecha);
            }
        }

        return null;
    }

    /**
     * Intervalos abertos que terminam depois de `de` e começam antes de `ate`: as "noites" que o
     * app transforma em eventos de funcionamento.
     *
     * @param  iterable<LocalHorario>  $horarios
     * @return list<array{CarbonImmutable, CarbonImmutable}> [abre, fecha], em ordem
     */
    public static function intervalosEntre(iterable $horarios, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        return array_values(array_filter(
            self::intervalos($horarios, $de->startOfDay()->subDay(), $ate->startOfDay()),
            fn (array $intervalo): bool => $intervalo[1] > $de && $intervalo[0] < $ate,
        ));
    }

    /**
     * Intervalos dos dias de `primeiro` a `ultimo` (um horário do dia anterior pode passar da
     * meia-noite e um do dia seguinte pode começar de madrugada, antes da virada), em ordem e já
     * juntando os que se encostam (ex.: 11h às 15h e 15h às 23h viram 11h às 23h).
     *
     * @param  iterable<LocalHorario>  $horarios
     * @return list<array{CarbonImmutable, CarbonImmutable}>
     */
    private static function intervalos(iterable $horarios, CarbonImmutable $primeiro, CarbonImmutable $ultimo): array
    {
        $intervalos = [];

        for ($dia = $primeiro->startOfDay(); $dia <= $ultimo; $dia = $dia->addDay()) {

            foreach ($horarios as $horario) {
                if ($horario->dia_semana !== $dia->dayOfWeek) {
                    continue;
                }

                $abre = $dia->setTimeFromTimeString($horario->abre);
                $fecha = $dia->setTimeFromTimeString($horario->fecha);
                $intervalos[] = [$abre, $fecha <= $abre ? $fecha->addDay() : $fecha];
            }
        }

        usort($intervalos, fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $juntos = [];

        foreach ($intervalos as $intervalo) {
            $ultimo = array_key_last($juntos);

            if ($ultimo !== null && $intervalo[0] <= $juntos[$ultimo][1]) {
                $juntos[$ultimo][1] = $juntos[$ultimo][1]->max($intervalo[1]);

                continue;
            }

            $juntos[] = $intervalo;
        }

        return $juntos;
    }
}
