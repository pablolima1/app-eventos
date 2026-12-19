<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\UsuarioFiltrosData;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Contas cadastradas, vistas pela equipe no painel.
 */
final class UsuarioService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(UsuarioFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->userRepository->paginateForPanel($filtros, UsuarioFiltrosData::POR_PAGINA);
    }
}
