<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Categoria;
use App\Repositories\Contracts\CategoriaRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class CategoriaRepository implements CategoriaRepositoryInterface
{
    public function allOrderedByName(): Collection
    {
        return Categoria::query()->orderBy('nome')->get();
    }
}
