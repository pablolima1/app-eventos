<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\DashboardCidadeData;
use App\Data\DashboardData;
use App\Data\DashboardEventoData;
use App\Models\Cidade;
use App\Models\Evento;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use Carbon\CarbonImmutable;

/**
 * Números do painel inicial: movimento da última semana, agenda por cidade e fila de moderação.
 */
final class DashboardService
{
    public const int DIAS_DO_GRAFICO = 30;

    public const int EVENTOS_EM_ALTA = 5;

    public function __construct(
        private readonly DashboardRepositoryInterface $dashboardRepository,
    ) {}

    public function resumo(): DashboardData
    {
        $agora = CarbonImmutable::now();
        $semanaPassada = $agora->subDays(7);
        $duasSemanas = $agora->subDays(14);

        $confirmacoes = $this->dashboardRepository->countPresencesCreatedBetween($semanaPassada, $agora);
        $confirmacoesAntes = $this->dashboardRepository->countPresencesCreatedBetween($duasSemanas, $semanaPassada);
        $contas = $this->dashboardRepository->countAppUsersCreatedBetween($semanaPassada, $agora);
        $contasAntes = $this->dashboardRepository->countAppUsersCreatedBetween($duasSemanas, $semanaPassada);

        return new DashboardData(
            eventos_proxima_semana: $this->dashboardRepository->countPublishedEventsBetween($agora, $agora->addDays(7)),
            confirmacoes_semana: $confirmacoes,
            confirmacoes_variacao: $this->variacao($confirmacoes, $confirmacoesAntes),
            novas_contas_semana: $contas,
            novas_contas_variacao: $this->variacao($contas, $contasAntes),
            denuncias_pendentes: $this->dashboardRepository->countPendingReports(),
            confirmacoes_por_dia: $this->confirmacoesPorDia($agora),
            eventos_em_alta: array_values($this->dashboardRepository->hottestUpcomingEvents(self::EVENTOS_EM_ALTA)
                ->map(fn (Evento $evento): DashboardEventoData => DashboardEventoData::fromModel($evento))
                ->all()),
            cidades: array_values($this->dashboardRepository->activeCitiesWithUpcomingCounts($agora)
                ->map(fn (Cidade $cidade): DashboardCidadeData => DashboardCidadeData::fromModel($cidade))
                ->all()),
        );
    }

    /**
     * Um ponto por dia, com zero nos dias sem confirmação (a linha do tempo não pode ter buracos).
     *
     * @return list<array{dia: string, total: int}>
     */
    private function confirmacoesPorDia(CarbonImmutable $agora): array
    {
        $inicio = $agora->subDays(self::DIAS_DO_GRAFICO - 1)->startOfDay();
        $totais = $this->dashboardRepository->presencesPerDay($inicio, $agora);
        $dias = [];

        for ($dia = $inicio; $dia->lessThanOrEqualTo($agora); $dia = $dia->addDay()) {
            $chave = $dia->toDateString();
            $dias[] = ['dia' => $chave, 'total' => $totais[$chave] ?? 0];
        }

        return $dias;
    }

    private function variacao(int $atual, int $anterior): ?float
    {
        return $anterior === 0 ? null : round(($atual - $anterior) / $anterior * 100, 1);
    }
}
