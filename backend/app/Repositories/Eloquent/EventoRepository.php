<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\EventoFiltrosData;
use App\Enums\EventoPeriodo;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Repositories\Contracts\EventoRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementação Eloquent do repositório de eventos: queries e persistência, sem regra de negócio.
 */
final class EventoRepository implements EventoRepositoryInterface
{
    public function paginate(EventoFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        $agora = now();

        return Evento::query()
            ->with(['local' => fn ($query) => $query->withTrashed(), 'cidade'])
            ->where('tipo', TipoEvento::Especial)
            ->when($filtros->busca, fn (Builder $query, string $busca) => $query->where('titulo', 'like', "%{$busca}%"))
            ->when($filtros->cidade_id, fn (Builder $query, int $cidadeId) => $query->where('cidade_id', $cidadeId))
            ->when($filtros->status, fn (Builder $query, StatusEvento $status) => $query->where('status', $status))
            ->when($filtros->periodo === EventoPeriodo::Proximos, fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->where('termina_em', '>=', $agora)
                    ->orWhere(fn (Builder $query) => $query->whereNull('termina_em')->where('inicia_em', '>=', $agora->subHours(6))))
                ->orderBy('inicia_em'))
            ->when($filtros->periodo === EventoPeriodo::Passados, fn (Builder $query) => $query
                ->where('inicia_em', '<', $agora)
                ->orderByDesc('inicia_em'))
            ->when($filtros->periodo === EventoPeriodo::Todos, fn (Builder $query) => $query->orderByDesc('inicia_em'))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $attributes): Evento
    {
        return Evento::query()->create($attributes);
    }

    public function update(Evento $evento, array $attributes): Evento
    {
        $evento->update($attributes);

        return $evento;
    }

    public function delete(Evento $evento): void
    {
        $evento->delete();
    }

    public function slugExists(string $slug): bool
    {
        return Evento::withTrashed()->where('slug', $slug)->exists();
    }

    public function syncCategorias(Evento $evento, array $categoriaIds): void
    {
        $evento->categorias()->sync($categoriaIds);
    }

    public function syncAtracoes(Evento $evento, array $atracaoIds): void
    {
        $comOrdem = [];

        foreach ($atracaoIds as $ordem => $atracaoId) {
            $comOrdem[$atracaoId] = ['ordem' => $ordem];
        }

        $evento->atracoes()->sync($comOrdem);
    }

    public function funcionamentosDesde(Local $local, CarbonImmutable $desde): Collection
    {
        return Evento::query()
            ->where('local_id', $local->id)
            ->where('tipo', TipoEvento::Funcionamento)
            ->where('termina_em', '>', $desde)
            ->withCount('presencas')
            ->orderBy('inicia_em')
            ->get();
    }

    public function especiaisPublicadosEntre(Local $local, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return Evento::query()
            ->where('local_id', $local->id)
            ->where('tipo', TipoEvento::Especial)
            ->where('status', StatusEvento::Publicado)
            ->where('inicia_em', '<', $ate)
            ->whereRaw('COALESCE(termina_em, DATE_ADD(inicia_em, INTERVAL ? HOUR)) > ?', [config()->integer('eventos.duracao_padrao_horas'), $de])
            ->orderBy('inicia_em')
            ->get();
    }

    public function moverPresencas(Evento $de, Evento $para): void
    {
        // O MySQL não deixa o UPDATE ler a própria tabela num subselect: os ids vêm antes.
        $jaNoDestino = Presenca::query()->where('evento_id', $para->id)->pluck('user_id')->all();

        Presenca::query()
            ->where('evento_id', $de->id)
            ->whereNotIn('user_id', $jaNoDestino)
            ->update(['evento_id' => $para->id]);

        Presenca::query()->where('evento_id', $de->id)->delete();
    }

    public function forceDelete(Evento $evento): void
    {
        $evento->forceDelete();
    }
}
