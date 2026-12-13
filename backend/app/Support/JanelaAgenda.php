<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PeriodoAgenda;
use Carbon\CarbonImmutable;

/**
 * Intervalo de datas de um período da agenda. Um evento entra quando começa antes do `fim`
 * e ainda não terminou no `inicio` (então eventos em andamento também aparecem).
 */
final readonly class JanelaAgenda
{
    public function __construct(
        public CarbonImmutable $inicio,
        public ?CarbonImmutable $fim,
    ) {}

    /**
     * @param  int  $horaVirada  Hora em que a "noite" termina (ex.: 5 = um evento à 1h ainda é de hoje)
     */
    public static function para(PeriodoAgenda $periodo, CarbonImmutable $agora, int $horaVirada): self
    {
        // Antes da virada (ex.: 2h da manhã) ainda é a noite do dia anterior.
        $diaDaNoite = $agora->subHours($horaVirada)->startOfDay();

        return match ($periodo) {
            PeriodoAgenda::Hoje => new self($agora, $diaDaNoite->addDay()->addHours($horaVirada)),
            PeriodoAgenda::FimDeSemana => self::fimDeSemana($agora, $diaDaNoite, $horaVirada),
            PeriodoAgenda::Proximos => new self($agora, null),
        };
    }

    /**
     * De sexta às 18h até segunda na hora da virada. No meio do fim de semana, começa agora.
     */
    private static function fimDeSemana(CarbonImmutable $agora, CarbonImmutable $diaDaNoite, int $horaVirada): self
    {
        $sexta = $diaDaNoite->startOfWeek(CarbonImmutable::MONDAY)->addDays(4)->setTime(18, 0);
        $segunda = $sexta->addDays(3)->startOfDay()->addHours($horaVirada);

        return new self($agora->max($sexta), $segunda);
    }
}
