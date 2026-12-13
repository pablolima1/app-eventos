<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\RecalcularTermometro;
use App\Models\Evento;
use App\Repositories\Contracts\TermometroRepositoryInterface;
use App\Support\Termometro;
use Carbon\CarbonImmutable;

/**
 * Recalcula o termômetro dos eventos a partir das presenças, das visualizações e do histórico do local.
 */
final class TermometroService
{
    public function __construct(
        private readonly TermometroRepositoryInterface $termometroRepository,
    ) {}

    public function recalcular(Evento $evento): ?int
    {
        $termometro = Termometro::fromConfig();
        $desde = CarbonImmutable::now()->subMonths(config()->integer('eventos.termometro.meses_historico'));

        $nota = $termometro->calcular(
            vou: $evento->total_vou,
            talvez: $evento->total_talvez,
            visualizacoes: $evento->total_visualizacoes,
            local: $this->termometroRepository->historicoDoLocal(
                $evento,
                $termometro->pesoTalvez(),
                config()->integer('eventos.termometro.eventos_historico'),
                $desde,
            ),
            cidade: $this->termometroRepository->historicoDaCidade($evento, $termometro->pesoTalvez(), $desde),
        );

        $this->termometroRepository->salvarNota($evento, $nota);

        return $nota;
    }

    /**
     * Coloca na fila o recálculo dos eventos em andamento que começam até a data.
     *
     * @return int quantos eventos entraram na fila
     */
    public function agendar(CarbonImmutable $ate): int
    {
        $ids = $this->termometroRepository->idsEmAndamentoAte($ate);

        foreach ($ids as $id) {
            RecalcularTermometro::dispatch($id);
        }

        return count($ids);
    }
}
