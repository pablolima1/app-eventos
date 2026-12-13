<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Cidade;
use App\Repositories\Eloquent\CidadeRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

#[Bind(CidadeRepository::class)]
interface CidadeRepositoryInterface
{
    /**
     * @return Collection<int, Cidade>
     */
    public function allOrderedByName(): Collection;

    /**
     * Cidades atendidas pelo app.
     *
     * @return Collection<int, Cidade>
     */
    public function allActive(): Collection;

    public function findActiveBySlug(string $slug): ?Cidade;
}
