<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Cidade;
use App\Repositories\Contracts\CidadeRepositoryInterface;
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
}
