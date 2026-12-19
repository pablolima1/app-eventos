<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\LocalExcecaoData;
use App\Data\LocalFiltrosData;
use App\Data\LocalHorarioData;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Local;
use App\Repositories\Contracts\LocalRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementação Eloquent do repositório de locais: queries e persistência, sem regra de negócio.
 */
final class LocalRepository implements LocalRepositoryInterface
{
    public function paginate(LocalFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return Local::query()
            ->with('cidade')
            ->withCount('eventos')
            ->when($filtros->busca, fn (Builder $query, string $busca) => $query->where(
                fn (Builder $query) => $query->where('nome', 'like', "%{$busca}%")
                    ->orWhere('bairro', 'like', "%{$busca}%")
                    ->orWhere('instagram', 'like', '%'.ltrim($busca, '@').'%'),
            ))
            ->when($filtros->cidade_id, fn (Builder $query, int $cidadeId) => $query->where('cidade_id', $cidadeId))
            ->orderBy($filtros->ordenar->value, $filtros->direcao->value)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function allWithCidade(): Collection
    {
        return Local::query()
            ->with('cidade')
            ->join('cidades', 'cidades.id', '=', 'locais.cidade_id')
            ->orderBy('cidades.nome')
            ->orderBy('locais.nome')
            ->select('locais.*')
            ->get();
    }

    public function findOrFail(int $id): Local
    {
        return Local::query()->findOrFail($id);
    }

    public function findWithTrashed(int $id): ?Local
    {
        return Local::withTrashed()->find($id);
    }

    public function create(array $attributes): Local
    {
        return Local::query()->create($attributes);
    }

    public function update(Local $local, array $attributes): Local
    {
        $local->update($attributes);

        return $local;
    }

    public function delete(Local $local): void
    {
        $local->delete();
    }

    public function replaceHorarios(Local $local, array $horarios): void
    {
        $local->horarios()->delete();
        $local->horarios()->createMany(array_map(fn (LocalHorarioData $horario): array => [
            'dia_semana' => $horario->dia_semana,
            'abre' => $horario->abre,
            'fecha' => $horario->fecha,
        ], $horarios));
        $local->unsetRelation('horarios');
    }

    public function replaceExcecoes(Local $local, array $excecoes, CarbonImmutable $desde): void
    {
        $local->excecoes()->where('data', '>=', $desde->toDateString())->delete();
        $local->excecoes()->createMany(array_map(fn (LocalExcecaoData $excecao): array => [
            'data' => $excecao->data,
            'abre' => $excecao->fechado ? null : $excecao->abre,
            'fecha' => $excecao->fechado ? null : $excecao->fecha,
            'motivo' => $excecao->motivo,
        ], $excecoes));
        $local->unsetRelation('excecoes');
    }

    public function excecoesDesde(Local $local, CarbonImmutable $desde): Collection
    {
        return $local->excecoes()->where('data', '>=', $desde->toDateString())->get();
    }

    public function slugExists(int $cidadeId, string $slug, ?int $ignorarId = null): bool
    {
        return Local::withTrashed()
            ->where('cidade_id', $cidadeId)
            ->where('slug', $slug)
            ->when($ignorarId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->exists();
    }

    public function hasUpcomingEvents(Local $local): bool
    {
        return $local->eventos()
            ->where('tipo', TipoEvento::Especial)
            ->where('status', StatusEvento::Publicado)
            ->where('inicia_em', '>=', now())
            ->exists();
    }

    public function findByNameInCity(int $cidadeId, string $nome): ?Local
    {
        return Local::query()
            ->where('cidade_id', $cidadeId)
            ->whereRaw('LOWER(nome) = ?', [mb_strtolower(trim($nome))])
            ->first();
    }

    public function allParaFuncionamento(CarbonImmutable $desde): Collection
    {
        return Local::query()
            ->where(fn (Builder $query) => $query
                ->whereHas('horarios')
                ->orWhereHas('excecoes', fn (Builder $query) => $query
                    ->whereNotNull('abre')
                    ->where('data', '>=', $desde->subDay()->toDateString()))
                ->orWhereHas('eventos', fn (Builder $query) => $query
                    ->where('tipo', TipoEvento::Funcionamento)
                    ->where('termina_em', '>', $desde)))
            ->with('horarios')
            ->orderBy('id')
            ->get();
    }
}
