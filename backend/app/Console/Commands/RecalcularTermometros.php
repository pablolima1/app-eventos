<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TermometroService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eventos:termometro {--todos : Todos os eventos futuros, não só os das próximas 24 horas}')]
#[Description('Coloca na fila o recálculo do termômetro dos eventos que ainda não terminaram')]
final class RecalcularTermometros extends Command
{
    public function handle(TermometroService $termometro): int
    {
        $ate = $this->option('todos') ? CarbonImmutable::now()->addYears(10) : CarbonImmutable::now()->addDay();
        $total = $termometro->agendar($ate);

        $this->info("{$total} evento(s) na fila para recalcular o termômetro.");

        return self::SUCCESS;
    }
}
