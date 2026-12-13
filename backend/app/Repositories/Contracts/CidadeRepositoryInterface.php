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

    /**
     * Todas as cidades para o painel, com `locais_count` e `eventos_futuros_count`.
     *
     * @return Collection<int, Cidade>
     */
    public function allWithCounts(): Collection;

    public function slugExists(string $slug, ?int $ignorarId = null): bool;

    public function hasLocais(Cidade $cidade): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Cidade;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Cidade $cidade, array $attributes): Cidade;

    public function delete(Cidade $cidade): void;
}
