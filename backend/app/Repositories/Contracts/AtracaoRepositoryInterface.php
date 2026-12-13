<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\AtracaoFiltrosData;
use App\Models\Atracao;
use App\Repositories\Eloquent\AtracaoRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

#[Bind(AtracaoRepository::class)]
interface AtracaoRepositoryInterface
{
    /**
     * Atrações com busca, filtro por tipo e total de eventos, ordenadas por nome.
     *
     * @return LengthAwarePaginator<int, Atracao>
     */
    public function paginate(AtracaoFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * @return Collection<int, Atracao>
     */
    public function allOrderedByName(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Atracao;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Atracao $atracao, array $attributes): Atracao;

    public function delete(Atracao $atracao): void;

    public function slugExists(string $slug): bool;
}
