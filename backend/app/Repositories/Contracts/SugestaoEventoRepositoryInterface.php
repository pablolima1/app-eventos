<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\SugestaoFiltrosData;
use App\Models\SugestaoEvento;
use App\Repositories\Eloquent\SugestaoEventoRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

#[Bind(SugestaoEventoRepository::class)]
interface SugestaoEventoRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SugestaoEvento;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SugestaoEvento $sugestao, array $attributes): SugestaoEvento;

    /**
     * Pendentes das mais antigas para as mais novas; as já analisadas, das mais recentes. Com `cidade`.
     *
     * @return LengthAwarePaginator<int, SugestaoEvento>
     */
    public function paginate(SugestaoFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    public function findPending(int $id): ?SugestaoEvento;

    /**
     * Trava a linha até o fim da transação, para duas pessoas da equipe não aprovarem a mesma sugestão.
     */
    public function findPendingForUpdate(int $id): ?SugestaoEvento;

    public function loadForReview(SugestaoEvento $sugestao): SugestaoEvento;

    public function countPending(): int;
}
