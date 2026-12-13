<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\SugestaoFiltrosData;
use App\Enums\StatusSugestao;
use App\Models\SugestaoEvento;
use App\Repositories\Contracts\SugestaoEventoRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class SugestaoEventoRepository implements SugestaoEventoRepositoryInterface
{
    public function create(array $attributes): SugestaoEvento
    {
        return SugestaoEvento::query()->create($attributes);
    }

    public function update(SugestaoEvento $sugestao, array $attributes): SugestaoEvento
    {
        $sugestao->update($attributes);

        return $sugestao;
    }

    public function paginate(SugestaoFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return SugestaoEvento::query()
            ->where('status', $filtros->status)
            ->with('cidade')
            ->when(
                $filtros->status === StatusSugestao::Pendente,
                fn (Builder $query) => $query->oldest()->oldest('id'),
                fn (Builder $query) => $query->latest('analisada_em')->latest('id'),
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findPending(int $id): ?SugestaoEvento
    {
        return SugestaoEvento::query()->whereKey($id)->where('status', StatusSugestao::Pendente)->first();
    }

    public function findPendingForUpdate(int $id): ?SugestaoEvento
    {
        return SugestaoEvento::query()
            ->whereKey($id)
            ->where('status', StatusSugestao::Pendente)
            ->lockForUpdate()
            ->first();
    }

    public function loadForReview(SugestaoEvento $sugestao): SugestaoEvento
    {
        return $sugestao->load(['cidade', 'evento', 'analista']);
    }

    public function countPending(): int
    {
        return SugestaoEvento::query()->where('status', StatusSugestao::Pendente)->count();
    }
}
