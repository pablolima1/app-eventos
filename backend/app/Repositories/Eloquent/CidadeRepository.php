<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\StatusEvento;
use App\Models\Cidade;
use App\Models\Local;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class CidadeRepository implements CidadeRepositoryInterface
{
    public function allOrderedByName(): Collection
    {
        return Cidade::query()->orderBy('nome')->get();
    }

    public function allActive(): Collection
    {
        return Cidade::query()->where('ativa', true)->orderBy('nome')->get();
    }

    public function findActiveBySlug(string $slug): ?Cidade
    {
        return Cidade::query()->where('ativa', true)->where('slug', $slug)->first();
    }

    public function allWithCounts(): Collection
    {
        return Cidade::query()
            ->withCount([
                'locais',
                'eventos as eventos_futuros_count' => fn (Builder $query) => $query
                    ->where('status', StatusEvento::Publicado)
                    ->where('inicia_em', '>=', now()),
            ])
            ->orderByDesc('ativa')
            ->orderBy('nome')
            ->get();
    }

    public function slugExists(string $slug, ?int $ignorarId = null): bool
    {
        return Cidade::query()
            ->where('slug', $slug)
            ->when($ignorarId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->exists();
    }

    public function hasLocais(Cidade $cidade): bool
    {
        return Local::withTrashed()->where('cidade_id', $cidade->id)->exists();
    }

    public function create(array $attributes): Cidade
    {
        return Cidade::query()->create($attributes);
    }

    public function update(Cidade $cidade, array $attributes): Cidade
    {
        $cidade->update($attributes);

        return $cidade;
    }

    public function delete(Cidade $cidade): void
    {
        $cidade->delete();
    }
}
