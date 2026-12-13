<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Categoria;
use App\Repositories\Eloquent\CategoriaRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

#[Bind(CategoriaRepository::class)]
interface CategoriaRepositoryInterface
{
    /**
     * @return Collection<int, Categoria>
     */
    public function allOrderedByName(): Collection;
}
