<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\PapelUsuario;
use App\Enums\StatusDenuncia;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Cidade;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class DashboardRepository implements DashboardRepositoryInterface
{
    public function countPublishedEventsBetween(CarbonImmutable $de, CarbonImmutable $ate): int
    {
        return Evento::query()
            ->where('tipo', TipoEvento::Especial)
            ->where('status', StatusEvento::Publicado)
            ->whereBetween('inicia_em', [$de, $ate])
            ->count();
    }

    public function countPresencesCreatedBetween(CarbonImmutable $de, CarbonImmutable $ate): int
    {
        return Presenca::query()->whereBetween('created_at', [$de, $ate])->count();
    }

    public function countAppUsersCreatedBetween(CarbonImmutable $de, CarbonImmutable $ate): int
    {
        return User::query()
            ->where('papel', PapelUsuario::Usuario)
            ->whereBetween('created_at', [$de, $ate])
            ->count();
    }

    public function countPendingReports(): int
    {
        return Denuncia::query()->whereIn('status', [StatusDenuncia::Aberta, StatusDenuncia::EmAnalise])->count();
    }

    public function presencesPerDay(CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $porDia = [];

        Presenca::query()
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->whereBetween('created_at', [$de, $ate])
            ->groupBy('dia')
            ->toBase()
            ->get()
            ->each(function (object $linha) use (&$porDia): void {
                $dia = $linha->dia ?? null;
                $total = $linha->total ?? null;

                if (is_string($dia) && is_numeric($total)) {
                    $porDia[$dia] = (int) $total;
                }
            });

        return $porDia;
    }

    public function hottestUpcomingEvents(int $limite): Collection
    {
        return Evento::query()
            ->where('status', StatusEvento::Publicado)
            ->where('inicia_em', '>=', now())
            ->with(['local', 'cidade'])
            ->orderByDesc('total_vou')
            ->orderBy('inicia_em')
            ->limit($limite)
            ->get();
    }

    public function activeCitiesWithUpcomingCounts(CarbonImmutable $agora): Collection
    {
        $publicadosAte = fn (CarbonImmutable $ate) => fn (Builder $query) => $query
            ->where('tipo', TipoEvento::Especial)
            ->where('status', StatusEvento::Publicado)
            ->whereBetween('inicia_em', [$agora, $ate]);

        return Cidade::query()
            ->where('ativa', true)
            ->withCount([
                'eventos as eventos_semana_count' => $publicadosAte($agora->addDays(7)),
                'eventos as eventos_mes_count' => $publicadosAte($agora->addDays(30)),
            ])
            ->orderBy('nome')
            ->get();
    }
}
