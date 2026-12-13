<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\EventoFiltrosData;
use App\Enums\EventoPeriodo;
use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Repositories\Contracts\EventoRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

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
}
