<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Categoria;
use Spatie\LaravelData\Data;

final class CategoriaData extends Data
{
    public function __construct(
        public string $slug,
        public string $nome,
    ) {}

    public static function fromModel(Categoria $categoria): self
    {
        return new self(slug: $categoria->slug, nome: $categoria->nome);
    }
}
