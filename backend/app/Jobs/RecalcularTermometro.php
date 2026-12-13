<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Evento;
use App\Services\TermometroService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Recalcula o termômetro de um evento. Único por evento enquanto espera na fila:
 * várias presenças seguidas geram um só recálculo.
 */
final class RecalcularTermometro implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public function __construct(
        public readonly int $eventoId,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->eventoId;
    }

    public function handle(TermometroService $termometro): void
    {
        $evento = Evento::query()->find($this->eventoId);

        if ($evento !== null) {
            $termometro->recalcular($evento);
        }
    }
}
