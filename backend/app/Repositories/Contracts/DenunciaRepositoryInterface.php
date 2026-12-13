<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Denuncia;
use App\Models\User;
use App\Repositories\Eloquent\DenunciaRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Model;

#[Bind(DenunciaRepository::class)]
interface DenunciaRepositoryInterface
{
    /**
     * Denúncia ainda não resolvida desta pessoa sobre o mesmo alvo (evita duplicar a fila).
     */
    public function findPendingBy(User $denunciante, Model $alvo): ?Denuncia;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createFor(User $denunciante, Model $alvo, array $attributes): Denuncia;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Denuncia $denuncia, array $attributes): Denuncia;
}
