<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\StatusEvento;
use App\Enums\StatusPresenca;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class PresencaRepository implements PresencaRepositoryInterface
{
    public function findForUser(Evento $evento, User $user): ?Presenca
    {
        return Presenca::query()->where('evento_id', $evento->id)->where('user_id', $user->id)->first();
    }

    public function save(Evento $evento, User $user, array $attributes): Presenca
    {
        return Presenca::query()->updateOrCreate(['evento_id' => $evento->id, 'user_id' => $user->id], $attributes);
    }

    public function delete(Presenca $presenca): void
    {
        $presenca->delete();
    }

    public function deleteAllForUser(User $user): Collection
    {
        $eventos = Evento::query()
            ->whereIn('id', Presenca::query()->where('user_id', $user->id)->select('evento_id'))
            ->get();

        Presenca::query()->where('user_id', $user->id)->delete();

        return $eventos;
    }

    public function refreshTotals(Evento $evento): void
    {
        $totais = Presenca::query()
            ->where('evento_id', $evento->id)
            ->selectRaw('SUM(status = ?) as vou, SUM(status = ?) as talvez', [StatusPresenca::Vou->value, StatusPresenca::Talvez->value])
            ->toBase()
            ->first();

        $evento->forceFill([
            'total_vou' => is_object($totais) && is_numeric($totais->vou ?? null) ? (int) $totais->vou : 0,
            'total_talvez' => is_object($totais) && is_numeric($totais->talvez ?? null) ? (int) $totais->talvez : 0,
        ])->save();
    }

    public function paginateVisibleTo(Evento $evento, User $visitante, int $perPage): LengthAwarePaginator
    {
        $pessoaSegueVisitante = fn (QueryBuilder $query) => $query
            ->selectRaw('1')->from('seguidores')
            ->whereColumn('seguidores.seguidor_id', 'presencas.user_id')
            ->where('seguidores.seguido_id', $visitante->id);

        $visitanteSeguePessoa = fn (QueryBuilder $query) => $query
            ->selectRaw('1')->from('seguidores')
            ->where('seguidores.seguidor_id', $visitante->id)
            ->whereColumn('seguidores.seguido_id', 'presencas.user_id');

        return Presenca::query()
            ->select('presencas.*')
            ->selectRaw(
                'EXISTS (SELECT 1 FROM seguidores WHERE seguidor_id = ? AND seguido_id = presencas.user_id) as visitante_segue',
                [$visitante->id],
            )
            ->join('users', 'users.id', '=', 'presencas.user_id')
            ->where('presencas.evento_id', $evento->id)
            ->where('presencas.user_id', '!=', $visitante->id)
            ->whereNull('users.deleted_at')
            ->where('users.status', StatusUsuario::Ativo)
            ->whereNotExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')->from('bloqueios')
                ->where(fn (QueryBuilder $query) => $query
                    ->where('bloqueios.bloqueador_id', $visitante->id)
                    ->whereColumn('bloqueios.bloqueado_id', 'presencas.user_id'))
                ->orWhere(fn (QueryBuilder $query) => $query
                    ->whereColumn('bloqueios.bloqueador_id', 'presencas.user_id')
                    ->where('bloqueios.bloqueado_id', $visitante->id)))
            ->where(fn (Builder $query) => $query
                ->where('presencas.visibilidade', Visibilidade::Todos)
                ->orWhere(fn (Builder $query) => $query
                    ->where('presencas.visibilidade', Visibilidade::QuemSigo)
                    ->whereExists($pessoaSegueVisitante))
                ->orWhere(fn (Builder $query) => $query
                    ->where('presencas.visibilidade', Visibilidade::Mutuos)
                    ->whereExists($pessoaSegueVisitante)
                    ->whereExists($visitanteSeguePessoa)))
            ->with('user')
            ->orderByDesc('visitante_segue')
            ->orderByDesc('presencas.created_at')
            ->orderByDesc('presencas.id')
            ->paginate($perPage);
    }

    public function paginateUpcomingForUser(User $user, int $perPage): LengthAwarePaginator
    {
        $duracaoPadrao = config()->integer('eventos.duracao_padrao_horas');

        return Evento::query()
            ->select('eventos.*')
            ->join('presencas', 'presencas.evento_id', '=', 'eventos.id')
            ->where('presencas.user_id', $user->id)
            ->whereHas('local')
            ->whereIn('eventos.status', [StatusEvento::Publicado, StatusEvento::Cancelado])
            ->whereRaw(
                'COALESCE(eventos.termina_em, DATE_ADD(eventos.inicia_em, INTERVAL ? HOUR)) >= ?',
                [$duracaoPadrao, now()],
            )
            ->with(['local.cidade', 'categorias'])
            ->orderBy('eventos.inicia_em')
            ->paginate($perPage);
    }

    public function registerView(Evento $evento, string $visitanteHash): bool
    {
        $nova = DB::table('visualizacoes_evento')->insertOrIgnore([
            'evento_id' => $evento->id,
            'visitante_hash' => $visitanteHash,
            'dia' => now()->toDateString(),
        ]) > 0;

        if ($nova) {
            Evento::query()->whereKey($evento->id)->increment('total_visualizacoes');
        }

        return $nova;
    }
}
