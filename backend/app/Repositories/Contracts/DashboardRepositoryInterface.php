<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Cidade;
use App\Models\Evento;
use App\Repositories\Eloquent\DashboardRepository;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

/**
 * Números do painel inicial. Só leitura.
 */
#[Bind(DashboardRepository::class)]
interface DashboardRepositoryInterface
{
    public function countPublishedEventsBetween(CarbonImmutable $de, CarbonImmutable $ate): int;

    public function countPresencesCreatedBetween(CarbonImmutable $de, CarbonImmutable $ate): int;

    /**
     * Contas do público (sem a equipe) criadas no período.
     */
    public function countAppUsersCreatedBetween(CarbonImmutable $de, CarbonImmutable $ate): int;

    public function countPendingReports(): int;

    /**
     * Confirmações por dia ("Y-m-d" => total), só dos dias que tiveram alguma.
     *
     * @return array<string, int>
     */
    public function presencesPerDay(CarbonImmutable $de, CarbonImmutable $ate): array;

    /**
     * Eventos publicados por vir com mais "vou", com local e cidade.
     *
     * @return Collection<int, Evento>
     */
    public function hottestUpcomingEvents(int $limite): Collection;

    /**
     * Cidades ativas com `eventos_semana_count` e `eventos_mes_count` (publicados, por vir).
     *
     * @return Collection<int, Cidade>
     */
    public function activeCitiesWithUpcomingCounts(CarbonImmutable $agora): Collection;
}
