<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\AtracaoFiltrosData;
use App\Enums\TipoAtracao;
use App\Models\Atracao;
use App\Repositories\Contracts\AtracaoRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class AtracaoRepository implements AtracaoRepositoryInterface
{
    public function paginate(AtracaoFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return Atracao::query()
            ->withCount('eventos')
            ->when($filtros->busca, fn (Builder $query, string $busca) => $query->where(
                fn (Builder $query) => $query->where('nome', 'like', "%{$busca}%")
                    ->orWhere('instagram', 'like', '%'.ltrim($busca, '@').'%'),
            ))
            ->when($filtros->tipo, fn (Builder $query, TipoAtracao $tipo) => $query->where('tipo', $tipo))
            ->orderBy('nome')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function allOrderedByName(): Collection
    {
        return Atracao::query()->orderBy('nome')->get();
    }

    public function create(array $attributes): Atracao
    {
        return Atracao::query()->create($attributes);
    }

    public function update(Atracao $atracao, array $attributes): Atracao
    {
        $atracao->update($attributes);

        return $atracao;
    }

    public function delete(Atracao $atracao): void
    {
        $atracao->delete();
    }

    public function slugExists(string $slug): bool
    {
        return Atracao::withTrashed()->where('slug', $slug)->exists();
    }
}
